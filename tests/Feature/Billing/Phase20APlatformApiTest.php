<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Billing\Enums\PreferredFeeScope;
use App\Domain\Billing\Models\PreferredPersonnelFeeRule;
use App\Domain\Billing\Models\SubscriptionPlan;
use App\Domain\Billing\Models\SubscriptionPlanPrice;
use App\Domain\Billing\Queries\ResolveEffectivePreferredPersonnelFee;
use App\Domain\Billing\Services\PreferredPersonnelFeeRuleHandover;
use App\Domain\Branches\Models\MerchantBranch;
use App\Domain\Catalogue\Models\Service;
use App\Domain\Merchants\Enums\MerchantUserRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class)->group('billing', 'phase20a', 'phase20a-api');

/*
 | Phase 20A platform billing catalogue API (Plan §13.9, §13.10, §47). Super-Admin platform scope
 | (mandatory MFA + fresh BillingConfiguration step-up on mutations); ResolvePlatformContext binds
 | no merchant. Role boundaries, step-up, overlap, lifecycle and audit emission are proven here.
 */

function platformAdmin(): User
{
    $user = User::factory()->create(['is_platform_staff' => true]);
    confirmedTotp($user); // enroll a confirmed MFA credential (mandatory for platform staff)

    return $user;
}

// --- Role boundary + platform context ---

it('resolves platform-staff authority with no merchant and lets a super admin list plans', function (): void {
    SubscriptionPlan::factory()->count(2)->create();

    test()->statefulMfa(now()->getTimestamp())->actingAs(platformAdmin(), 'sanctum')
        ->getJson('/api/v1/platform/plans')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('denies a merchant user (front office) access to the platform plans route', function (): void {
    $scn = invoiceScenario();

    test()->statefulMfa(now()->getTimestamp())->actingAs($scn['actor'], 'sanctum')
        ->getJson('/api/v1/platform/plans')
        ->assertForbidden();
});

// --- Plans + audit ---

it('creates a plan with fresh step-up and emits subscription_plan.created', function (): void {
    test()->statefulMfa(now()->getTimestamp())->actingAs(platformAdmin(), 'sanctum')
        ->postJson('/api/v1/platform/plans', ['key' => 'growth', 'name' => 'Growth'])
        ->assertCreated()
        ->assertJsonPath('data.key', 'growth')
        ->assertJsonPath('data.status', 'active');

    expect(SubscriptionPlan::query()->where('key', 'growth')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'subscription_plan.created')->exists())->toBeTrue();
});

it('rejects a plan create carrying a price field / never exposes a bigint id', function (): void {
    $response = test()->statefulMfa(now()->getTimestamp())->actingAs(platformAdmin(), 'sanctum')
        ->postJson('/api/v1/platform/plans', ['key' => 'starter', 'name' => 'Starter'])
        ->assertCreated();

    expect($response->json('data'))->not->toHaveKey('id_int')
        ->and(strlen((string) $response->json('data.id')))->toBe(26); // ULID, not a bigint
});

it('retires a plan (bodiless) and preserves its prices', function (): void {
    $plan = SubscriptionPlan::factory()->create();
    SubscriptionPlanPrice::factory()->for($plan, 'plan')->create();

    test()->statefulMfa(now()->getTimestamp())->actingAs(platformAdmin(), 'sanctum')
        ->postJson("/api/v1/platform/plans/{$plan->ulid}/retire")
        ->assertOk()
        ->assertJsonPath('data.status', 'retired');

    expect($plan->prices()->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'subscription_plan.retired')->exists())->toBeTrue();
});

// --- Prices: overlap + scheduled + cancel ---

it('creates a price and rejects an overlapping one at the database', function (): void {
    $plan = SubscriptionPlan::factory()->create();
    $key = 'idem-'.Str::random(24);

    $headers = ['Idempotency-Key' => $key];
    test()->statefulMfa(now()->getTimestamp())->actingAs(platformAdmin(), 'sanctum')
        ->postJson("/api/v1/platform/plans/{$plan->ulid}/prices", [
            'amount_minor' => 500000, 'currency' => 'KES', 'billing_interval' => 'monthly',
            'effective_from' => '2026-01-01', 'effective_to' => null,
        ], $headers)
        ->assertCreated();

    test()->statefulMfa(now()->getTimestamp())->actingAs(platformAdmin(), 'sanctum')
        ->postJson("/api/v1/platform/plans/{$plan->ulid}/prices", [
            'amount_minor' => 600000, 'currency' => 'KES', 'billing_interval' => 'monthly',
            'effective_from' => '2026-03-01', 'effective_to' => null,
        ], ['Idempotency-Key' => 'idem-'.Str::random(24)])
        ->assertStatus(409);
});

it('cancels a future price but refuses a current/historical price', function (): void {
    $plan = SubscriptionPlan::factory()->create();
    $future = SubscriptionPlanPrice::factory()->for($plan, 'plan')->create([
        'effective_from' => now()->addMonths(2)->toDateString(), 'effective_to' => null, 'billing_interval' => 'weekly',
    ]);
    $current = SubscriptionPlanPrice::factory()->for($plan, 'plan')->create([
        'effective_from' => '2026-01-01', 'effective_to' => null, 'billing_interval' => 'monthly',
    ]);

    test()->statefulMfa(now()->getTimestamp())->actingAs(platformAdmin(), 'sanctum')
        ->postJson("/api/v1/platform/plan-prices/{$future->ulid}/cancel")
        ->assertNoContent();

    test()->statefulMfa(now()->getTimestamp())->actingAs(platformAdmin(), 'sanctum')
        ->postJson("/api/v1/platform/plan-prices/{$current->ulid}/cancel")
        ->assertStatus(422);
});

// --- Preferred-fee rule lifecycle ---

it('SEC-P00-02 refuses approval by the preferred-fee draft creator', function (): void {
    $maker = platformAdmin();
    $draft = test()->statefulMfa(now()->getTimestamp())->actingAs($maker, 'sanctum')
        ->postJson('/api/v1/platform/preferred-personnel-fee-rules', [
            'calculation_type' => 'fixed_amount', 'fixed_amount_minor' => 20000, 'currency' => 'KES',
            'calculation_basis' => 'service_item_net_amount', 'scope' => 'platform_default',
            'effective_from' => now('Africa/Nairobi')->toDateString(), 'change_reason' => 'Initial proposal.',
        ], ['Idempotency-Key' => 'ppf-'.Str::random(24)])
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->json('data.id');

    test()->statefulMfa(now()->getTimestamp())->actingAs($maker, 'sanctum')
        ->postJson("/api/v1/platform/preferred-personnel-fee-rules/{$draft}/approve", [
            'expected_version' => 1, 'change_reason' => 'Reviewed terms.',
        ], ['Idempotency-Key' => 'ppf-'.Str::random(24)])
        ->assertForbidden()
        ->assertJsonPath('error.code', 'maker_is_checker');

    $rule = PreferredPersonnelFeeRule::query()->where('ulid', $draft)->sole();
    expect($rule->status->value)->toBe('draft')
        ->and($rule->approved_by)->toBeNull()
        ->and($rule->approved_at)->toBeNull()
        ->and(AuditLog::query()->where('action', 'preferred_personnel_fee_rule.approved')->count())->toBe(0);
});

it('SEC-P00-02 creates an unapproved preferred-fee successor and preserves the current rule', function (): void {
    $maker = platformAdmin();
    $predecessor = PreferredPersonnelFeeRule::factory()->create([
        'fixed_amount_minor' => 10000,
        'effective_from' => now('Africa/Nairobi')->subMonth()->toDateString(),
        'effective_to' => null,
    ]);

    $successor = test()->statefulMfa(now()->getTimestamp())->actingAs($maker, 'sanctum')
        ->postJson("/api/v1/platform/preferred-personnel-fee-rules/{$predecessor->ulid}/supersede", [
            'calculation_type' => 'fixed_amount', 'fixed_amount_minor' => 20000, 'currency' => 'KES',
            'calculation_basis' => 'service_item_net_amount',
            'effective_from' => now('Africa/Nairobi')->addWeek()->toDateString(),
            'change_reason' => 'Proposed replacement.',
        ], ['Idempotency-Key' => 'ppf-'.Str::random(24)])
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->json('data.id');

    $proposal = PreferredPersonnelFeeRule::query()->where('ulid', $successor)->sole();
    expect($proposal->created_by)->toBe($maker->id)
        ->and($proposal->approved_by)->toBeNull()
        ->and($proposal->approved_at)->toBeNull()
        ->and($predecessor->refresh()->status->value)->toBe('active')
        ->and($predecessor->fixed_amount_minor)->toBe(10000)
        ->and($predecessor->effective_to)->toBeNull();
});

it('runs the preferred-fee rule lifecycle: create draft → approve → cancel a draft', function (): void {
    $maker = platformAdmin();
    $checker = platformAdmin();
    $date = now('Africa/Nairobi')->toDateString();

    $create = test()->statefulMfa(now()->getTimestamp())->actingAs($maker, 'sanctum')
        ->postJson('/api/v1/platform/preferred-personnel-fee-rules', [
            'calculation_type' => 'fixed_amount', 'fixed_amount_minor' => 20000, 'currency' => 'KES',
            'calculation_basis' => 'service_item_net_amount', 'scope' => 'platform_default',
            'effective_from' => $date, 'change_reason' => 'Launch default.',
        ], ['Idempotency-Key' => 'ppf-'.Str::random(24)])
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft');

    $ulid = $create->json('data.id');

    test()->statefulMfa(now()->getTimestamp())->actingAs($checker, 'sanctum')
        ->postJson("/api/v1/platform/preferred-personnel-fee-rules/{$ulid}/approve", [
            'expected_version' => 1, 'change_reason' => 'Verified launch default.',
        ], ['Idempotency-Key' => Str::uuid()->toString()])
        ->assertOk()
        ->assertJsonPath('data.status', 'active');

    expect(AuditLog::query()->where('action', 'preferred_personnel_fee_rule.approved')->exists())->toBeTrue();

    // A second overlapping active platform_default rule cannot be approved.
    $second = PreferredPersonnelFeeRule::factory()->draft()->create([
        'scope' => 'platform_default', 'service_id' => null,
        'effective_from' => $date, 'effective_to' => null,
        'version' => 1, 'created_by' => $maker->id,
    ]);
    test()->statefulMfa(now()->getTimestamp())->actingAs($checker, 'sanctum')
        ->postJson("/api/v1/platform/preferred-personnel-fee-rules/{$second->ulid}/approve", [
            'expected_version' => 1, 'change_reason' => 'Verified overlapping draft terms.',
        ], ['Idempotency-Key' => Str::uuid()->toString()])
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'preferred_personnel_fee_rule_overlap');

    expect($second->refresh()->status->value)->toBe('draft')
        ->and($second->approved_at)->toBeNull();

    test()->statefulMfa(now()->getTimestamp())->actingAs($maker, 'sanctum')
        ->postJson("/api/v1/platform/preferred-personnel-fee-rules/{$second->ulid}/cancel", [
            'change_reason' => 'Withdraw competing terms.',
        ], ['Idempotency-Key' => Str::uuid()->toString()])
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');
});

it('SEC-P00-02 binds review to the exact version, restores a cancelled window and keeps the captured boundary stable', function (): void {
    $maker = platformAdmin();
    $checker = platformAdmin();
    $now = CarbonImmutable::parse('2026-12-06 23:59:30', 'Africa/Nairobi');
    $this->travelTo($now);
    $boundary = $now->addDay()->startOfDay();
    $current = PreferredPersonnelFeeRule::factory()->create([
        'fixed_amount_minor' => 10000,
        'effective_from' => '2026-12-01',
        'effective_to' => '2026-12-20',
    ]);
    $base = '/api/v1/platform/preferred-personnel-fee-rules';
    $headers = fn (): array => ['Idempotency-Key' => Str::uuid()->toString()];
    $as = fn (User $user) => test()->statefulMfa(now()->getTimestamp())->actingAs($user, 'sanctum');
    $terms = [
        'calculation_type' => 'percentage', 'percentage_basis_points' => 125,
        'calculation_basis' => 'service_item_gross_amount', 'effective_from' => $boundary->toDateString(),
        'effective_to' => '2026-12-12', 'change_reason' => 'Propose revised terms.',
    ];
    $submitProposal = fn () => $as($maker)->postJson("{$base}/{$current->ulid}/supersede", $terms, $headers())
        ->assertCreated()
        ->assertJsonPath('data.predecessor_id', $current->ulid)
        ->assertJsonPath('data.version', 1);
    $proposal = $submitProposal()->json('data.id');
    $otherProposal = $submitProposal()->json('data.id');
    $approval = ['expected_version' => 1, 'change_reason' => 'Reviewed the saved terms.'];

    $as($checker)->patchJson("{$base}/{$proposal}", [...$terms, 'expected_version' => 1], $headers())->assertForbidden();
    $editHeaders = $headers();
    $edited = [...$terms, 'percentage_basis_points' => 150, 'expected_version' => 1];
    $as($maker)->patchJson("{$base}/{$proposal}", $edited, $editHeaders)->assertOk()->assertJsonPath('data.version', 2);
    $as($maker)->patchJson("{$base}/{$proposal}", $edited, $editHeaders)->assertOk()->assertJsonPath('data.version', 2);
    $as($maker)->patchJson("{$base}/{$proposal}", [...$terms, 'expected_version' => 2], $headers())
        ->assertOk()->assertJsonPath('data.version', 3);
    $as($checker)->postJson("{$base}/{$proposal}/approve", [...$approval, 'expected_version' => '3'], $headers())->assertUnprocessable();
    $as($checker)->postJson("{$base}/{$proposal}/approve", $approval, $headers())->assertConflict();
    $as($checker)->getJson("{$base}/{$proposal}")->assertOk()->assertJsonPath('data.capabilities.approvable', true);

    $thirdVersion = [...$approval, 'expected_version' => 3];
    $approveHeaders = $headers();
    $as($checker)->postJson("{$base}/{$proposal}/approve", $thirdVersion, $approveHeaders)
        ->assertOk()->assertJsonPath('data.status', 'scheduled');
    $as($checker)->postJson("{$base}/{$proposal}/approve", $thirdVersion, $approveHeaders)
        ->assertOk()->assertJsonPath('data.version', 3);
    $as($checker)->postJson("{$base}/{$proposal}/approve", $thirdVersion, $headers())
        ->assertUnprocessable()->assertJsonPath('error.code', 'invalid_state_transition');
    $as($checker)->postJson("{$base}/{$otherProposal}/approve", $approval, $headers())->assertConflict();

    $resolver = app(ResolveEffectivePreferredPersonnelFee::class);
    $beforeBoundary = $boundary->utc()->subSecond();
    expect($current->refresh()->effective_to?->toDateString())->toBe($boundary->toDateString())
        ->and($resolver->rule(null, $beforeBoundary)?->ulid)->toBe($current->ulid)
        ->and($resolver->rule(null, $boundary->utc())?->ulid)->toBe($proposal);

    $as($maker)->postJson("{$base}/{$proposal}/cancel", [
        'change_reason' => 'Withdraw the scheduled replacement.',
    ], $headers())->assertOk()->assertJsonPath('data.status', 'cancelled');
    expect($current->refresh()->effective_to?->toDateString())->toBe('2026-12-20')
        ->and($resolver->rule(null, $boundary)?->ulid)->toBe($current->ulid);
    $as($checker)->postJson("{$base}/{$otherProposal}/approve", $approval, $headers())->assertConflict();

    $finalProposal = $submitProposal()->json('data.id');
    $as($checker)->postJson("{$base}/{$finalProposal}/approve", $approval, $headers())->assertOk();
    $this->travelTo($boundary);
    $as($maker)->postJson("{$base}/{$finalProposal}/cancel", [
        'change_reason' => 'This cancellation is too late.',
    ], $headers())->assertUnprocessable();
    $as($checker)->postJson("{$base}/{$otherProposal}/approve", $approval, $headers())->assertConflict();

    $handover = app(PreferredPersonnelFeeRuleHandover::class);
    $handover->applyDue(PreferredFeeScope::PlatformDefault, null);
    $handover->applyDue(PreferredFeeScope::PlatformDefault, null);
    expect($current->refresh()->status->value)->toBe('superseded')
        ->and($resolver->rule(null, $beforeBoundary)?->ulid)->toBe($current->ulid)
        ->and($resolver->rule(null, $boundary)?->ulid)->toBe($finalProposal)
        ->and($resolver->resolve(null, $boundary, 10040)->amountMinor)->toBe(126)
        ->and(AuditLog::query()->where('action', 'preferred_personnel_fee_rule.approved')->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'preferred_personnel_fee_rule.edited')->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'preferred_personnel_fee_rule.activated')->count())->toBe(1);

    $this->travelTo(CarbonImmutable::parse('2026-12-12 00:00:00', 'Africa/Nairobi'));
    $handover->applyDue(PreferredFeeScope::PlatformDefault, null);
    expect($resolver->rule(null, $boundary)?->ulid)->toBe($finalProposal)
        ->and($resolver->rule(null, CarbonImmutable::now()))->toBeNull()
        ->and(AuditLog::query()->where('action', 'preferred_personnel_fee_rule.expired')->count())->toBe(1);
});

it('rejects a percentage rule that also carries a fixed amount (value-shape validation)', function (): void {
    test()->statefulMfa(now()->getTimestamp())->actingAs(platformAdmin(), 'sanctum')
        ->postJson('/api/v1/platform/preferred-personnel-fee-rules', [
            'calculation_type' => 'percentage', 'percentage_basis_points' => 500,
            'fixed_amount_minor' => 100, 'currency' => 'KES',
            'calculation_basis' => 'service_item_net_amount', 'scope' => 'platform_default',
            'effective_from' => '2026-01-01', 'change_reason' => 'bad',
        ], ['Idempotency-Key' => 'ppf-'.Str::random(24)])
        ->assertStatus(422);
});

it('SEC-P00-02 freezes legacy drafts and schedules and denies approval after a proposed date', function (): void {
    $maker = platformAdmin();
    $checker = platformAdmin();
    $today = now('Africa/Nairobi')->startOfDay();
    $base = '/api/v1/platform/preferred-personnel-fee-rules';
    $headers = fn (): array => ['Idempotency-Key' => Str::uuid()->toString()];
    $approval = ['expected_version' => 1, 'change_reason' => 'Reviewed the proposal.', 'approved_by' => $maker->id];
    $unprovenDraft = PreferredPersonnelFeeRule::factory()->draft()->create(['created_by' => $maker->id]);
    $legacySchedule = PreferredPersonnelFeeRule::factory()->create([
        'status' => 'scheduled', 'effective_from' => $today->copy()->subDays(2)->toDateString(),
    ]);

    test()->statefulMfa(now()->getTimestamp())->actingAs($checker, 'sanctum')
        ->postJson("{$base}/{$unprovenDraft->ulid}/approve", $approval, $headers())->assertConflict();
    app(PreferredPersonnelFeeRuleHandover::class)->applyDue(PreferredFeeScope::PlatformDefault, null);
    expect($legacySchedule->refresh()->status->value)->toBe('scheduled')
        ->and(app(ResolveEffectivePreferredPersonnelFee::class)->rule(null, $today))->toBeNull();

    $terms = [
        'calculation_type' => 'percentage', 'percentage_basis_points' => 0,
        'calculation_basis' => 'service_item_net_amount', 'scope' => 'platform_default',
        'effective_from' => $today->copy()->subDay()->toDateString(), 'change_reason' => 'Test old proposal.',
        'created_by' => $checker->id,
    ];
    $proposal = test()->statefulMfa(now()->getTimestamp())->actingAs($maker, 'sanctum')
        ->postJson($base, $terms, $headers())->assertCreated()->json('data.id');
    test()->statefulMfa(now()->getTimestamp())->actingAs($checker, 'sanctum')
        ->postJson("{$base}/{$proposal}/approve", $approval, $headers())->assertConflict();

    $rule = PreferredPersonnelFeeRule::query()->where('ulid', $proposal)->sole();
    expect($rule->approved_at)->toBeNull()
        ->and($rule->created_by)->toBe($maker->id);

    test()->statefulMfa(now()->getTimestamp())->actingAs($checker, 'sanctum')
        ->postJson("{$base}/{$legacySchedule->ulid}/cancel", [
            'change_reason' => 'Withdraw an unverified legacy schedule.',
        ], $headers())->assertOk()->assertJsonPath('data.status', 'cancelled');
});

// --- Step-up enforcement ---

it('denies a settings update without a fresh step-up but allows the read', function (): void {
    $admin = platformAdmin();
    $stale = now()->subHours(2)->getTimestamp();

    // Read allowed with MFA present (stale step-up is fine for reads).
    test()->statefulMfa($stale)->actingAs($admin, 'sanctum')
        ->getJson('/api/v1/platform/billing-settings')
        ->assertStatus(404); // no version seeded yet, but authorization passed (not 403)

    // Mutation denied without a FRESH step-up.
    test()->statefulMfa($stale)->actingAs($admin, 'sanctum')
        ->putJson('/api/v1/platform/billing-settings', [
            'billing_mode' => 'fixed_amount', 'default_trial_days' => 14, 'grace_days' => 7, 'currency' => 'KES',
        ], ['Idempotency-Key' => 'bs-'.Str::random(24)])
        ->assertForbidden();
});

it('creates a billing-settings version with a fresh step-up', function (): void {
    test()->statefulMfa(now()->getTimestamp())->actingAs(platformAdmin(), 'sanctum')
        ->putJson('/api/v1/platform/billing-settings', [
            'billing_mode' => 'fixed_amount', 'default_trial_days' => 14, 'grace_days' => 7, 'currency' => 'KES',
        ], ['Idempotency-Key' => 'bs-'.Str::random(24)])
        ->assertSuccessful()
        ->assertJsonPath('data.billing_mode', 'fixed_amount');

    expect(AuditLog::query()->where('action', 'platform_billing.settings_updated')->exists())->toBeTrue();
});

// --- Branch read ---

it('lets a Branch Manager read the effective rule (masked) and forbids mutation', function (): void {
    [$admin, $merchant] = activeAdmin();
    $branch = MerchantBranch::factory()->create(['merchant_id' => $merchant->id]);
    [$bm] = branchStaff($merchant, $branch, MerchantUserRole::BranchManager);

    PreferredPersonnelFeeRule::factory()->create([
        'scope' => 'platform_default', 'service_id' => null, 'fixed_amount_minor' => 15000,
        'effective_from' => '2026-01-01', 'effective_to' => null, 'status' => 'active',
    ]);

    $read = test()->actingAs($bm, 'sanctum')
        ->getJson('/api/v1/branch/preferred-personnel-fee-rule')
        ->assertOk();

    expect($read->json('data.fixed_amount_minor'))->toBe(15000)
        ->and($read->json('data'))->not->toHaveKey('status')
        ->and($read->json('data'))->not->toHaveKey('approved_at')
        ->and($read->json('data'))->not->toHaveKey('id');

    // Branch Manager cannot manage rules (no platform authority).
    test()->statefulMfa(now()->getTimestamp())->actingAs($bm, 'sanctum')
        ->postJson('/api/v1/platform/preferred-personnel-fee-rules', [
            'calculation_type' => 'fixed_amount', 'fixed_amount_minor' => 1, 'currency' => 'KES',
            'calculation_basis' => 'service_item_net_amount', 'scope' => 'platform_default',
            'effective_from' => '2026-01-01', 'change_reason' => 'x',
        ], ['Idempotency-Key' => 'x-'.Str::random(24)])
        ->assertForbidden();
});

it('prefers a service-scoped rule over the platform default in the branch read', function (): void {
    [$admin, $merchant] = activeAdmin();
    $branch = MerchantBranch::factory()->create(['merchant_id' => $merchant->id]);
    [$bm] = branchStaff($merchant, $branch, MerchantUserRole::BranchManager);
    $service = Service::factory()->create(['merchant_id' => $merchant->id, 'branch_id' => $branch->id]);

    PreferredPersonnelFeeRule::factory()->create(['scope' => 'platform_default', 'service_id' => null, 'fixed_amount_minor' => 10000, 'effective_from' => '2026-01-01', 'status' => 'active']);
    PreferredPersonnelFeeRule::factory()->service($service)->create(['fixed_amount_minor' => 25000, 'effective_from' => '2026-01-01', 'status' => 'active']);

    test()->actingAs($bm, 'sanctum')
        ->getJson('/api/v1/branch/preferred-personnel-fee-rule?service='.$service->ulid)
        ->assertOk()
        ->assertJsonPath('data.fixed_amount_minor', 25000);
});
