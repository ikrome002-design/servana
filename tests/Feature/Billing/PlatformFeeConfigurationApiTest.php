<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Billing\Models\PlatformFeeConfiguration;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class)->group('billing', 'phase20e', 'phase20e-config-api');

/*
 | Phase 20E Increment 6 — platform-fee configuration API (Plan §51, §52). Super-Admin platform scope;
 | mandatory MFA and fresh BillingConfiguration step-up and idempotency on mutations.
 | ResolvePlatformContext binds no merchant. Role boundaries, MFA/step-up,
 | validation, ULID-only output, server-owned-field rejection, and audit emission are proven here.
 */

function pfcAdmin(): User
{
    $user = User::factory()->create(['is_platform_staff' => true]);
    confirmedTotp($user);

    return $user;
}

function pfcIdem(): array
{
    return ['Idempotency-Key' => 'pfc-'.Str::random(24)];
}

/** @return array<string,mixed> */
function pfcPayload(array $overrides = []): array
{
    return array_merge([
        'billing_mode' => 'percentage_on_merchant_client_invoice',
        'percentage_basis_points' => 250,
        'tier_behavior' => 'customer_centric',
        'fee_basis_type' => 'merchant_client_invoice_service_subtotal',
        'currency' => 'KES',
        // Effective dates are Africa/Nairobi business dates (approval refuses a past date; SEC-P00-01 B1).
        'effective_from' => pfcToday(),
        'change_reason' => 'Initial percentage fee configuration.',
    ], $overrides);
}

function pfcToday(int $days = 0): string
{
    return CarbonImmutable::now('Africa/Nairobi')->addDays($days)->toDateString();
}

it('lets a super admin list configurations', function (): void {
    test()->statefulMfa(now()->getTimestamp())->actingAs(pfcAdmin(), 'sanctum')
        ->getJson('/api/v1/platform/billing/platform-fee-configurations')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('denies a non-platform user the configuration route', function (): void {
    $merchantUser = User::factory()->create(['is_platform_staff' => false]);
    confirmedTotp($merchantUser);

    test()->statefulMfa(now()->getTimestamp())->actingAs($merchantUser, 'sanctum')
        ->getJson('/api/v1/platform/billing/platform-fee-configurations')
        ->assertForbidden();
});

it('creates a draft configuration (ULID-only, status ignored) and emits configuration_created', function (): void {
    $response = test()->statefulMfa(now()->getTimestamp())->actingAs(pfcAdmin(), 'sanctum')
        ->postJson('/api/v1/platform/billing/platform-fee-configurations', pfcPayload([
            'status' => 'active', // authoritative field — must be IGNORED
        ]), pfcIdem())
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.percentage_basis_points', 250);

    expect(strlen((string) $response->json('data.id')))->toBe(26)
        ->and($response->json('data'))->not->toHaveKey('created_by')
        ->and($response->json('data'))->not->toHaveKey('approved_by')
        ->and(AuditLog::query()->where('action', 'platform_fee.configuration_created')->exists())->toBeTrue();
});

it('denies a create without a fresh step-up (stale step-up)', function (): void {
    $stale = now()->subHours(2)->getTimestamp();

    test()->statefulMfa($stale)->actingAs(pfcAdmin(), 'sanctum')
        ->postJson('/api/v1/platform/billing/platform-fee-configurations', pfcPayload(), pfcIdem())
        ->assertForbidden();
});

it('requires an Idempotency-Key and replays the stored create', function (): void {
    $admin = pfcAdmin();
    $key = pfcIdem();

    $first = test()->statefulMfa(now()->getTimestamp())->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/platform/billing/platform-fee-configurations', pfcPayload(), $key)
        ->assertCreated();

    $second = test()->statefulMfa(now()->getTimestamp())->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/platform/billing/platform-fee-configurations', pfcPayload(), $key)
        ->assertCreated();

    expect($second->json('data.id'))->toBe($first->json('data.id'))
        ->and(PlatformFeeConfiguration::query()->count())->toBe(1);
});

it('rolls back a configuration and its audit when the replay record cannot commit', function (): void {
    $admin = pfcAdmin();
    $key = pfcIdem();
    $route = '/api/v1/platform/billing/platform-fee-configurations';
    $request = test()->statefulMfa(now()->getTimestamp())->actingAs($admin, 'sanctum');

    DB::statement("ALTER TABLE idempotency_keys ADD CONSTRAINT test_reject_platform_fee_replay_completion CHECK (state <> 'completed') NOT VALID");
    try {
        $request->postJson($route, pfcPayload(), $key)->assertStatus(500);
    } finally {
        DB::statement('ALTER TABLE idempotency_keys DROP CONSTRAINT test_reject_platform_fee_replay_completion');
    }

    expect(PlatformFeeConfiguration::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('action', 'platform_fee.configuration_created')->count())->toBe(0)
        ->and(DB::table('idempotency_keys')->where('route_name', 'platform.platform-fee-configurations.store')->count())->toBe(0);

    $created = $request->postJson($route, pfcPayload(), $key)->assertCreated();
    $request->postJson($route, pfcPayload(), $key)->assertCreated()->assertExactJson($created->json());
    expect(PlatformFeeConfiguration::query()->count())->toBe(1)
        ->and(AuditLog::query()->where('action', 'platform_fee.configuration_created')->count())->toBe(1);
});

it('rejects a basis-points value above 100%', function (): void {
    test()->statefulMfa(now()->getTimestamp())->actingAs(pfcAdmin(), 'sanctum')
        ->postJson('/api/v1/platform/billing/platform-fee-configurations', pfcPayload(['percentage_basis_points' => 10001]), pfcIdem())
        ->assertStatus(422);
});

it('drives the full lifecycle: create → update → approve (active) and blocks editing an approved config', function (): void {
    $admin = pfcAdmin();
    // Maker/checker (SEC-P00-01; Plan §19.3/§19.5, ADR-007): the creator may not approve, so a DISTINCT
    // synthetic administrator with the same entitlement approves. Same-actor denial is proven in
    // PlatformFeeConfigurationMakerCheckerTest.
    $checker = pfcAdmin();

    $created = test()->statefulMfa(now()->getTimestamp())->actingAs($admin, 'sanctum')
        ->postJson('/api/v1/platform/billing/platform-fee-configurations', pfcPayload(), pfcIdem())
        ->assertCreated();
    $ulid = (string) $created->json('data.id');

    $draftPath = "/api/v1/platform/billing/platform-fee-configurations/{$ulid}";
    $editPayload = pfcPayload(['percentage_basis_points' => 300, 'change_reason' => 'Revised terms for review@example.test']);
    $editKey = pfcIdem();
    $maker = test()->statefulMfa(now()->getTimestamp())->actingAs($admin, 'sanctum');
    $maker->patchJson($draftPath, $editPayload)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'idempotency_key_required');

    // The creator's edit produces version 2. Replaying it cannot increment the version again.
    $edited = $maker->patchJson($draftPath, $editPayload, $editKey)
        ->assertOk()
        ->assertJsonPath('data.percentage_basis_points', 300)
        ->assertJsonPath('data.version', 2);
    $maker->patchJson($draftPath, $editPayload, $editKey)->assertOk()->assertExactJson($edited->json());
    $maker->patchJson($draftPath, pfcPayload(['percentage_basis_points' => 301]), $editKey)
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'idempotency_key_reused_with_different_request');
    $editAudit = AuditLog::query()->where('action', 'platform_fee.configuration_updated')->sole();
    expect($editAudit->context['change_reason'])->toBe('Revised terms for [redacted]');

    // approve → active (effective today) by the distinct checker, bound to the version reviewed
    test()->statefulMfa(now()->getTimestamp())->actingAs($checker, 'sanctum')
        ->postJson("/api/v1/platform/billing/platform-fee-configurations/{$ulid}/approve", ['change_reason' => 'Go live', 'expected_version' => 2], pfcIdem())
        ->assertOk()
        ->assertJsonPath('data.status', 'active');

    // editing an approved config is rejected (immutable — supersede instead)
    test()->statefulMfa(now()->getTimestamp())->actingAs($admin, 'sanctum')
        ->patchJson($draftPath, pfcPayload(['percentage_basis_points' => 400]), pfcIdem())
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'platform_fee_configuration_not_editable');

    $approvalAudit = AuditLog::query()->where('action', 'platform_fee.configuration_approved')->sole();
    expect($approvalAudit->context['change_reason'])->toBe('Go live')
        ->and($approvalAudit->context['reviewed_version'])->toBe(2)
        ->and($editAudit->fresh()->context['change_reason'])->toBe('Revised terms for [redacted]');
});

it('proposes a successor for an active configuration as an unapproved draft (SEC-P00-01 B1)', function (): void {
    // Superseded behaviour (owner amendment 1 December 2026 §5.1): supersede used to create an already
    // approved successor and supersede the predecessor in the maker's own request. It now only proposes.
    $admin = pfcAdmin();
    $active = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->active()->create([
        'currency' => 'KES', 'effective_from' => today()->subYear(), 'effective_to' => null,
    ]);

    test()->statefulMfa(now()->getTimestamp())->actingAs($admin, 'sanctum')
        ->postJson("/api/v1/platform/billing/platform-fee-configurations/{$active->ulid}/supersede", pfcPayload([
            'percentage_basis_points' => 300, 'effective_from' => pfcToday(),
        ]), pfcIdem())
        ->assertCreated()
        ->assertJsonPath('data.status', 'draft')
        ->assertJsonPath('data.approved_at', null)
        ->assertJsonPath('data.version', 1)
        ->assertJsonPath('data.predecessor_id', $active->ulid)
        ->assertJsonPath('data.percentage_basis_points', 300);

    expect($active->fresh()->status->value)->toBe('active')
        ->and($active->fresh()->effective_to)->toBeNull()
        ->and(AuditLog::query()->where('action', 'platform_fee.configuration_created')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('action', 'platform_fee.configuration_superseded')->exists())->toBeFalse();
});

it('rejects an overlapping approval with a 409', function (): void {
    $admin = pfcAdmin();
    PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->active()->create([
        'currency' => 'KES', 'effective_from' => today()->subYear(), 'effective_to' => null,
    ]);
    $draft = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->draft()->create([
        'currency' => 'KES', 'effective_from' => pfcToday(), 'effective_to' => null,
    ]);

    test()->statefulMfa(now()->getTimestamp())->actingAs($admin, 'sanctum')
        ->postJson("/api/v1/platform/billing/platform-fee-configurations/{$draft->ulid}/approve", ['change_reason' => 'go', 'expected_version' => 1], pfcIdem())
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'platform_fee_configuration_overlap');
});
