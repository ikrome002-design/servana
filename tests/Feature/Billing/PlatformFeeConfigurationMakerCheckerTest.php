<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Billing\Actions\ApprovePlatformFeeConfiguration;
use App\Domain\Billing\Enums\BillingMode;
use App\Domain\Billing\Exceptions\PlatformFeeException;
use App\Domain\Billing\Models\PlatformFeeConfiguration;
use App\Domain\Billing\Models\PlatformFeeLedgerEntry;
use App\Domain\Billing\Queries\ResolveEffectivePlatformFeeConfiguration;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class)->group('billing', 'phase20e', 'phase20e-config-api', 'security', 'sec-p00-01');

/*
 | SEC-P00-01 — platform-fee configuration maker/checker (Plan §2.1 rule 7, §9 rule 4 step
 | "maker/checker incompatibility", §9 rule 16, §19.3 `platform.platform_fee.configure` MC entry
 | "configuration approver should differ from its creator", §19.5 "same-user maker/checker conflict denial for every MC pair"; ADR-007
 | per-artifact actor identity → `403 maker_is_checker`, no small-team bypass).
 |
 | The guard compares the trusted authenticated actor (`users.id`) with the PERSISTED, row-locked
 | `created_by` inside the approval transaction. A denial leaves the configuration, the effective-fee
 | resolution, the fee ledger and the audit chain exactly as they were. All identities are synthetic.
 */

function mcAdmin(): User
{
    $user = User::factory()->create(['is_platform_staff' => true]);
    confirmedTotp($user);

    return $user;
}

/** UTC midnight of the Africa/Nairobi business date `$days` from today (effective dates are Nairobi dates). */
function mcDay(int $days = 0): CarbonImmutable
{
    return CarbonImmutable::parse(CarbonImmutable::now('Africa/Nairobi')->addDays($days)->toDateString());
}

function mcIdem(): array
{
    return ['Idempotency-Key' => 'sec-p00-01-'.Str::random(24)];
}

/** @return array<string,mixed> */
function mcPayload(array $overrides = []): array
{
    return array_merge([
        'billing_mode' => 'percentage_on_merchant_client_invoice',
        'percentage_basis_points' => 250,
        'tier_behavior' => 'customer_centric',
        'fee_basis_type' => 'merchant_client_invoice_service_subtotal',
        'currency' => 'KES',
        'effective_from' => mcDay()->toDateString(),
        'change_reason' => 'Synthetic SEC-P00-01 configuration.',
    ], $overrides);
}

/** Create a draft over HTTP as `$maker` (fresh MFA/step-up + idempotency) and return its ULID. */
function mcDraftBy(User $maker, array $overrides = []): string
{
    $response = test()->statefulMfa(now()->getTimestamp())->actingAs($maker, 'sanctum')
        ->postJson('/api/v1/platform/billing/platform-fee-configurations', mcPayload($overrides), mcIdem())
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft');

    return (string) $response->json('data.id');
}

function mcApprove(User $actor, string $ulid, array $body = [], ?array $headers = null): TestResponse
{
    return test()->statefulMfa(now()->getTimestamp())->actingAs($actor, 'sanctum')
        ->postJson(
            "/api/v1/platform/billing/platform-fee-configurations/{$ulid}/approve",
            array_merge(['change_reason' => 'Synthetic approval.', 'expected_version' => 1], $body),
            $headers ?? mcIdem(),
        );
}

function mcApprovedAudits(): int
{
    return AuditLog::query()->where('action', 'platform_fee.configuration_approved')->count();
}

/** @return array<string,mixed> the persisted, approval-relevant state of one configuration */
function mcState(string $ulid): array
{
    $row = PlatformFeeConfiguration::query()->where('ulid', $ulid)->firstOrFail();

    return [
        'status' => $row->status->value,
        'created_by' => $row->created_by,
        'approved_by' => $row->approved_by,
        'approved_at' => $row->approved_at?->toIso8601String(),
        'change_reason' => $row->change_reason,
        'percentage_basis_points' => $row->percentage_basis_points,
    ];
}

// ---- SEC-AC-02 reproduction + distinct-actor control (HTTP) --------------------------------------------

it('SEC-P00-01: denies the creator approving their own configuration (403 maker_is_checker, nothing changes)', function (): void {
    $maker = mcAdmin();
    $ulid = mcDraftBy($maker);
    $before = mcState($ulid);
    $auditIds = AuditLog::query()->pluck('id')->all();

    $response = mcApprove($maker, $ulid)
        ->assertForbidden()
        ->assertJsonPath('error.code', 'maker_is_checker');

    // No other actor identity is disclosed in the denial.
    expect((string) $response->getContent())
        ->not->toContain((string) $maker->email)
        ->not->toContain('created_by')
        ->not->toContain('approved_by');

    expect(mcState($ulid))->toBe($before)
        ->and($before['status'])->toBe('draft')
        ->and($before['approved_by'])->toBeNull()
        ->and(mcApprovedAudits())->toBe(0)
        // The only new audit row is the pre-existing step-up middleware event that precedes the action;
        // the denial adds no platform-fee event (no success audit, no invented denial event).
        ->and(AuditLog::query()->whereNotIn('id', $auditIds)->pluck('action')->all())->toBe(['mfa.step_up_succeeded'])
        ->and(app(ResolveEffectivePlatformFeeConfiguration::class)->find(BillingMode::PercentageOnMerchantClientInvoice, 'KES', mcDay()))->toBeNull()
        ->and(PlatformFeeLedgerEntry::query()->count())->toBe(0);
});

it('SEC-P00-01: lets a distinct authorized administrator approve exactly once with true checker attribution', function (): void {
    $maker = mcAdmin();
    $checker = mcAdmin();
    $ulid = mcDraftBy($maker);

    mcApprove($checker, $ulid)
        ->assertOk()
        ->assertJsonPath('data.status', 'active');

    $state = mcState($ulid);
    $audit = AuditLog::query()->where('action', 'platform_fee.configuration_approved')->sole();

    expect($state['created_by'])->toBe($maker->id)
        ->and($state['approved_by'])->toBe($checker->id)
        ->and($state['approved_at'])->not->toBeNull()
        ->and($audit->actor_id)->toBe($checker->id)
        ->and(app(ResolveEffectivePlatformFeeConfiguration::class)->find(BillingMode::PercentageOnMerchantClientInvoice, 'KES', mcDay())?->ulid)->toBe($ulid);
});

it('SEC-P00-01: follows existing activation semantics — a future effective_from is scheduled, not active', function (): void {
    $maker = mcAdmin();
    $checker = mcAdmin();
    $ulid = mcDraftBy($maker, ['effective_from' => mcDay()->addMonth()->toDateString()]);

    mcApprove($checker, $ulid)->assertOk()->assertJsonPath('data.status', 'scheduled');

    expect(mcState($ulid)['approved_by'])->toBe($checker->id)
        ->and(app(ResolveEffectivePlatformFeeConfiguration::class)->find(BillingMode::PercentageOnMerchantClientInvoice, 'KES', mcDay()))->toBeNull();
});

// ---- SEC-AC-05 bypass and replay ------------------------------------------------------------------------

it('SEC-P00-01: ignores caller-supplied actor fields — spoofed approved_by/created_by cannot unlock self-approval', function (): void {
    $maker = mcAdmin();
    $other = mcAdmin();
    $ulid = mcDraftBy($maker);
    $before = mcState($ulid);

    mcApprove($maker, $ulid, [
        'approved_by' => $other->id,
        'created_by' => $other->id,
        'actor_id' => $other->id,
        'user_id' => $other->id,
    ])->assertForbidden()->assertJsonPath('error.code', 'maker_is_checker');

    expect(mcState($ulid))->toBe($before)->and(mcApprovedAudits())->toBe(0);
});

it('SEC-P00-01: a second session of the same user is still the same actor', function (): void {
    $maker = mcAdmin();
    $ulid = mcDraftBy($maker);

    // Fresh, independent authenticated session (new MFA/step-up timestamp) for the same users.id.
    test()->flushSession();
    mcApprove($maker, $ulid)->assertForbidden()->assertJsonPath('error.code', 'maker_is_checker');

    test()->flushSession();
    mcApprove($maker, $ulid)->assertForbidden()->assertJsonPath('error.code', 'maker_is_checker');

    expect(mcState($ulid)['status'])->toBe('draft')->and(mcApprovedAudits())->toBe(0);
});

it('SEC-P00-01: replays a denied attempt as the same denial (never false success) and leaves the checker path intact', function (): void {
    $maker = mcAdmin();
    $checker = mcAdmin();
    $ulid = mcDraftBy($maker);
    $key = mcIdem();

    mcApprove($maker, $ulid, [], $key)->assertForbidden()->assertJsonPath('error.code', 'maker_is_checker');
    mcApprove($maker, $ulid, [], $key)->assertForbidden()->assertJsonPath('error.code', 'maker_is_checker');

    expect(mcState($ulid)['status'])->toBe('draft');

    $checkerKey = mcIdem();
    $first = mcApprove($checker, $ulid, [], $checkerKey)->assertOk()->assertJsonPath('data.status', 'active');
    $replay = mcApprove($checker, $ulid, [], $checkerKey)->assertOk()->assertJsonPath('data.status', 'active');

    expect($replay->json('data.id'))->toBe($first->json('data.id'))
        ->and(mcApprovedAudits())->toBe(1)
        ->and(mcState($ulid)['approved_by'])->toBe($checker->id);
});

it('SEC-P00-01: an approved scheduled version is never approved again; it takes effect by date with its checker attribution intact', function (): void {
    // B1 replaced the former "approve a due scheduled row" activation path (which re-stamped approval
    // attribution) with the date-window handover: a reviewed scheduled version governs from its
    // effective_from without any second approval, by the maker or anybody else.
    $maker = mcAdmin();
    $checker = mcAdmin();
    $scheduled = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->scheduled()->create([
        'currency' => 'KES', 'effective_from' => mcDay(), 'effective_to' => null,
        'created_by' => $maker->id, 'approved_by' => $checker->id,
    ]);
    $before = mcState($scheduled->ulid);

    mcApprove($maker, $scheduled->ulid)->assertStatus(422)->assertJsonPath('error.code', 'invalid_state_transition');
    mcApprove($checker, $scheduled->ulid)->assertStatus(422)->assertJsonPath('error.code', 'invalid_state_transition');

    expect(mcState($scheduled->ulid))->toBe($before)
        ->and($before['status'])->toBe('scheduled')
        ->and($before['approved_by'])->toBe($checker->id)
        ->and(mcApprovedAudits())->toBe(0)
        // Already in force on its effective date — no approval needed, no gap.
        ->and(app(ResolveEffectivePlatformFeeConfiguration::class)->find(BillingMode::PercentageOnMerchantClientInvoice, 'KES', mcDay())?->ulid)->toBe($scheduled->ulid);
});

// ---- SEC-AC-06 state precedence -------------------------------------------------------------------------

it('SEC-P00-01: keeps the existing 422 invalid_state_transition precedence for non-approvable states', function (string $state): void {
    $maker = mcAdmin();
    $config = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->{$state}()->create([
        'currency' => 'KES', 'effective_from' => mcDay()->subYear(), 'effective_to' => null, 'created_by' => $maker->id,
    ]);
    $before = mcState($config->ulid);

    mcApprove($maker, $config->ulid)->assertStatus(422)->assertJsonPath('error.code', 'invalid_state_transition');

    expect(mcState($config->ulid))->toBe($before);
})->with(['active']);

it('SEC-P00-01: rejects approving a cancelled configuration with 422 regardless of actor', function (): void {
    $maker = mcAdmin();
    $checker = mcAdmin();
    $ulid = mcDraftBy($maker);

    test()->statefulMfa(now()->getTimestamp())->actingAs($maker, 'sanctum')
        ->postJson("/api/v1/platform/billing/platform-fee-configurations/{$ulid}/cancel", ['change_reason' => 'Withdrawn.'], mcIdem())
        ->assertOk()->assertJsonPath('data.status', 'cancelled');

    mcApprove($maker, $ulid)->assertStatus(422)->assertJsonPath('error.code', 'invalid_state_transition');
    mcApprove($checker, $ulid)->assertStatus(422)->assertJsonPath('error.code', 'invalid_state_transition');

    expect(mcState($ulid)['status'])->toBe('cancelled')->and(mcApprovedAudits())->toBe(0);
});

// ---- SEC-AC-03 direct action boundary -------------------------------------------------------------------

it('SEC-P00-01: enforces the rule at the action itself, against the persisted locked row (not a stale model)', function (): void {
    $maker = mcAdmin();
    $checker = mcAdmin();
    $draft = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->draft()->create([
        'currency' => 'KES', 'effective_from' => mcDay(), 'effective_to' => null, 'created_by' => $maker->id,
    ]);
    $action = app(ApprovePlatformFeeConfiguration::class);

    // A stale/tampered in-memory model claiming another creator cannot bypass the persisted maker.
    $stale = PlatformFeeConfiguration::query()->findOrFail($draft->id);
    $stale->created_by = $checker->id;

    try {
        $action->handle($stale, $maker, 'Direct self-approval attempt.', 1);
        $this->fail('Self-approval was not rejected.');
    } catch (PlatformFeeException $e) {
        expect($e->errorCode())->toBe('maker_is_checker')->and($e->status())->toBe(403);
    }

    $fresh = $draft->fresh();
    expect($fresh?->status->value)->toBe('draft')
        ->and($fresh?->approved_by)->toBeNull()
        ->and($fresh?->created_by)->toBe($maker->id)
        ->and(mcApprovedAudits())->toBe(0);

    $approved = $action->handle(PlatformFeeConfiguration::query()->findOrFail($draft->id), $checker, 'Distinct checker.', 1);
    expect($approved->status->value)->toBe('active')
        ->and($approved->approved_by)->toBe($checker->id)
        ->and(mcApprovedAudits())->toBe(1);
});

// ---- SEC-AC-07 finance non-regression -------------------------------------------------------------------

it('SEC-P00-01: a denied approval leaves the existing effective configuration and fee ledger untouched', function (): void {
    $maker = mcAdmin();
    $current = PlatformFeeConfiguration::factory()->percentage(200)->customerCentric()->active()->create([
        'currency' => 'KES', 'effective_from' => mcDay()->subYear(), 'effective_to' => mcDay()->addMonth(), 'created_by' => mcAdmin()->id,
    ]);
    $currentBefore = mcState($current->ulid);
    $ledger = PlatformFeeLedgerEntry::query()->count();
    $adjustments = DB::table('platform_fee_adjustments')->count();

    $ulid = mcDraftBy($maker, ['effective_from' => mcDay()->addMonth()->toDateString(), 'percentage_basis_points' => 900]);

    mcApprove($maker, $ulid)->assertForbidden()->assertJsonPath('error.code', 'maker_is_checker');

    $resolver = app(ResolveEffectivePlatformFeeConfiguration::class);
    expect(mcState($current->ulid))->toBe($currentBefore)
        ->and($resolver->find(BillingMode::PercentageOnMerchantClientInvoice, 'KES', mcDay())?->ulid)->toBe($current->ulid)
        ->and($resolver->find(BillingMode::PercentageOnMerchantClientInvoice, 'KES', mcDay()->addMonth()))->toBeNull()
        ->and(PlatformFeeLedgerEntry::query()->count())->toBe($ledger)
        ->and(DB::table('platform_fee_adjustments')->count())->toBe($adjustments)
        ->and(mcState($ulid)['status'])->toBe('draft');
});

// ---- SEC-AC-04 access boundaries on the approve route (unchanged envelope) --------------------------------

it('SEC-P00-01: keeps the existing access boundaries on approve for a would-be distinct checker', function (): void {
    $maker = mcAdmin();
    $ulid = mcDraftBy($maker);
    $route = "/api/v1/platform/billing/platform-fee-configurations/{$ulid}/approve";
    $body = ['change_reason' => 'Synthetic approval.', 'expected_version' => 1];

    // Each case starts from a clean guard AND a clean session: the draft request's identity and its MFA
    // timestamp must not leak into the boundary under test.
    $isolate = static function (): void {
        app('auth')->forgetGuards();
        test()->flushSession();
    };

    // Signed out.
    $isolate();
    test()->statefulMfa()->postJson($route, $body, mcIdem())->assertUnauthorized();

    // Merchant (non-platform) account.
    $isolate();
    $merchantUser = User::factory()->create(['is_platform_staff' => false]);
    confirmedTotp($merchantUser);
    test()->statefulMfa(now()->getTimestamp())->actingAs($merchantUser, 'sanctum')->postJson($route, $body, mcIdem())->assertForbidden();

    // Platform administrator without an MFA assertion in this session.
    $isolate();
    test()->statefulMfa()->actingAs(mcAdmin(), 'sanctum')->postJson($route, $body, mcIdem())->assertForbidden();

    // Platform administrator with a stale (expired) step-up.
    $isolate();
    test()->statefulMfa(now()->subHours(2)->getTimestamp())->actingAs(mcAdmin(), 'sanctum')->postJson($route, $body, mcIdem())->assertForbidden();

    // Suspended platform administrator.
    $isolate();
    $suspended = User::factory()->suspended()->create(['is_platform_staff' => true]);
    confirmedTotp($suspended);
    test()->statefulMfa(now()->getTimestamp())->actingAs($suspended, 'sanctum')->postJson($route, $body, mcIdem())
        ->assertUnauthorized()
        ->assertJsonPath('error.code', 'unauthenticated');

    expect(mcState($ulid)['status'])->toBe('draft')->and(mcApprovedAudits())->toBe(0);
});
