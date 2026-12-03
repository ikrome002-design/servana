<?php

declare(strict_types=1);

use App\Domain\Audit\Contracts\AuditRecorder;
use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Billing\Actions\ApprovePlatformFeeConfiguration;
use App\Domain\Billing\Actions\SupersedePlatformFeeConfiguration;
use App\Domain\Billing\Actions\UpdatePlatformFeeConfigurationDraft;
use App\Domain\Billing\Enums\BillingMode;
use App\Domain\Billing\Enums\PlatformFeeConfigurationStatus;
use App\Domain\Billing\Exceptions\PlatformFeeException;
use App\Domain\Billing\Models\PlatformFeeConfiguration;
use App\Domain\Billing\Models\PlatformFeeLedgerEntry;
use App\Domain\Billing\Queries\ResolveEffectivePlatformFeeConfiguration;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class)->group('billing', 'phase20e', 'phase20e-config-api', 'security', 'sec-p00-01', 'sec-p00-01-b1b2');

/*
 | SEC-P00-01 B1/B2 — owner amendment 1 December 2026 §5.1 (successor proposal + independent approval
 | + effective handover) and §5.2 (creator-only material editing + exact-version review).
 |
 | Three synthetic, distinct platform administrators: A (maker), B (another administrator) and
 | C (checker). Real PostgreSQL, real Sanctum/MFA/step-up/idempotency middleware for HTTP cases, direct
 | domain actions for the action boundary. Effective dates are Africa/Nairobi business dates.
 |
 | Tests in group `sec-p00-01-b1b2-red` use only the HTTP + factory surface common to the published
 | narrow head (c3f8debf) and this candidate, so the same bytes reproduce each defect on the old source.
 */

function swAdmin(): User
{
    $user = User::factory()->create(['is_platform_staff' => true]);
    confirmedTotp($user);

    return $user;
}

function swIdem(): array
{
    return ['Idempotency-Key' => 'sec-b1b2-'.Str::random(24)];
}

/** UTC midnight of the Africa/Nairobi business date `$days` from today. */
function swDay(int $days = 0): CarbonImmutable
{
    return CarbonImmutable::parse(CarbonImmutable::now('Africa/Nairobi')->addDays($days)->toDateString());
}

/** @return array<string,mixed> */
function swTerms(array $overrides = []): array
{
    return array_merge([
        'billing_mode' => 'percentage_on_merchant_client_invoice',
        'percentage_basis_points' => 300,
        'tier_behavior' => 'customer_centric',
        'fee_basis_type' => 'merchant_client_invoice_service_subtotal',
        'currency' => 'KES',
        'effective_from' => swDay()->toDateString(),
        'change_reason' => 'Synthetic SEC-P00-01 B1/B2 terms.',
    ], $overrides);
}

/** The approved version currently in force, created by one synthetic admin and approved by another. */
function swActive(array $overrides = []): PlatformFeeConfiguration
{
    return PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->active()->create(array_merge([
        'currency' => 'KES',
        'effective_from' => swDay(-365),
        'effective_to' => null,
        'created_by' => swAdmin()->id,
        'approved_by' => swAdmin()->id,
    ], $overrides));
}

function swHttp(User $actor): mixed
{
    app('auth')->forgetGuards();

    return test()->statefulMfa(now()->getTimestamp())->actingAs($actor, 'sanctum');
}

function swCreate(User $actor, array $overrides = []): TestResponse
{
    return swHttp($actor)->postJson('/api/v1/platform/billing/platform-fee-configurations', swTerms($overrides), swIdem());
}

function swPropose(User $actor, string $predecessorUlid, array $overrides = [], ?array $headers = null): TestResponse
{
    return swHttp($actor)->postJson(
        "/api/v1/platform/billing/platform-fee-configurations/{$predecessorUlid}/supersede",
        swTerms($overrides),
        $headers ?? swIdem(),
    );
}

function swEdit(User $actor, string $ulid, array $overrides = []): TestResponse
{
    return swHttp($actor)->patchJson("/api/v1/platform/billing/platform-fee-configurations/{$ulid}", swTerms($overrides), swIdem());
}

function swApprove(User $actor, string $ulid, mixed $version = 1, ?array $headers = null, array $extra = []): TestResponse
{
    $body = array_merge(['change_reason' => 'Synthetic independent approval.'], $extra);
    if ($version !== '__omit__') {
        $body['expected_version'] = $version;
    }

    return swHttp($actor)->postJson("/api/v1/platform/billing/platform-fee-configurations/{$ulid}/approve", $body, $headers ?? swIdem());
}

function swCancel(User $actor, string $ulid): TestResponse
{
    return swHttp($actor)->postJson("/api/v1/platform/billing/platform-fee-configurations/{$ulid}/cancel", ['change_reason' => 'Withdrawn.'], swIdem());
}

function swRow(string $ulid): PlatformFeeConfiguration
{
    return PlatformFeeConfiguration::query()->where('ulid', $ulid)->firstOrFail();
}

/** @return array<string,mixed> every persisted column of one configuration */
function swSnap(string $ulid): array
{
    return (array) DB::table('platform_fee_configurations')->where('ulid', $ulid)->first();
}

function swResolve(CarbonImmutable $on, BillingMode $mode = BillingMode::PercentageOnMerchantClientInvoice): ?string
{
    return app(ResolveEffectivePlatformFeeConfiguration::class)->find($mode, 'KES', $on)?->ulid;
}

function swAudits(string $action): int
{
    return AuditLog::query()->where('action', $action)->count();
}

/** @return array<string,string> table => md5 of every row (financial truth must not move) */
function swFinance(): array
{
    $digest = [];
    foreach (['invoices', 'invoice_items', 'platform_fee_ledger_entries', 'platform_fee_adjustments', 'platform_fee_disputes', 'subscription_invoices', 'subscription_invoice_items'] as $table) {
        $digest[$table] = (string) DB::selectOne("SELECT md5(coalesce(string_agg(t::text, '|' ORDER BY t.id), '')) AS h FROM {$table} t")->h;
    }

    return $digest;
}

// =========================================================================================================
// Reproductions (red on c3f8debf, green here)
// =========================================================================================================

it('B1 red: a maker supersede request creates only an unapproved draft and leaves the predecessor in force', function (): void {
    $a = swAdmin();
    $p = swActive();
    $before = swSnap($p->ulid);

    $response = swPropose($a, $p->ulid, ['percentage_basis_points' => 900])->assertCreated();

    expect(swSnap($p->ulid))->toBe($before)
        ->and(swResolve(swDay()))->toBe($p->ulid)
        ->and($response->json('data.status'))->toBe('draft')
        ->and($response->json('data.approved_at'))->toBeNull();

    $s = swRow((string) $response->json('data.id'));
    expect($s->created_by)->toBe($a->id)
        ->and($s->approved_by)->toBeNull()
        ->and(swAudits('platform_fee.configuration_superseded'))->toBe(0)
        ->and(swAudits('platform_fee.configuration_approved'))->toBe(0);
})->group('sec-p00-01-b1b2-red');

it('B2 red: another administrator cannot rewrite the creator\'s draft', function (): void {
    $a = swAdmin();
    $b = swAdmin();
    $ulid = (string) swCreate($a)->assertCreated()->json('data.id');
    $before = swSnap($ulid);

    swEdit($b, $ulid, ['percentage_basis_points' => 1])->assertForbidden()->assertJsonPath('error.code', 'permission_denied');

    expect(swSnap($ulid))->toBe($before)->and(swAudits('platform_fee.configuration_updated'))->toBe(0);
})->group('sec-p00-01-b1b2-red');

it('B2 red: an approval of the reviewed version is refused after the creator changes the terms', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $ulid = (string) swCreate($a, ['percentage_basis_points' => 250])->assertCreated()->json('data.id');
    // C reviews version 1 (250 bps); A then changes the terms before C's approval arrives.
    swEdit($a, $ulid, ['percentage_basis_points' => 900])->assertOk();
    $before = swSnap($ulid);

    swApprove($c, $ulid, 1)->assertStatus(409)->assertJsonPath('error.code', 'conflict');

    expect(swSnap($ulid))->toBe($before)
        ->and($before['status'])->toBe('draft')
        ->and(swAudits('platform_fee.configuration_approved'))->toBe(0);
})->group('sec-p00-01-b1b2-red');

it('B1 red: an approved future successor leaves the predecessor governing until its date (no gap)', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $p = swActive();

    $s = (string) swPropose($a, $p->ulid, ['effective_from' => swDay(7)->toDateString()])->assertCreated()->json('data.id');
    expect(swRow($p->ulid)->status->value)->toBe('active')
        ->and(swResolve(swDay()))->toBe($p->ulid);

    swApprove($c, $s, 1)->assertOk()->assertJsonPath('data.status', 'scheduled');

    expect(swResolve(swDay()))->toBe($p->ulid)
        ->and(swResolve(swDay(6)))->toBe($p->ulid)
        ->and(swResolve(swDay(7)))->toBe($s)
        ->and(swResolve(swDay(400)))->toBe($s);
})->group('sec-p00-01-b1b2-red');

it('B1 red: a late approval of a now-past effective date fails closed (no retrospective activation)', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $draft = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->draft()->create([
        'currency' => 'KES', 'effective_from' => swDay(-1), 'effective_to' => null, 'created_by' => $a->id,
    ]);
    $before = swSnap($draft->ulid);

    swApprove($c, $draft->ulid, 1)->assertStatus(422)->assertJsonPath('error.code', 'validation_failed');

    expect(swSnap($draft->ulid))->toBe($before)
        ->and(swResolve(swDay()))->toBeNull()
        ->and(swAudits('platform_fee.configuration_approved'))->toBe(0);
})->group('sec-p00-01-b1b2-red');

it('B1 red: an approved scheduled first configuration governs from its date without any second approval', function (): void {
    $s = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->scheduled()->create([
        'currency' => 'KES', 'effective_from' => swDay(3), 'effective_to' => null,
        'created_by' => swAdmin()->id, 'approved_by' => swAdmin()->id,
    ]);

    expect(swResolve(swDay(2)))->toBeNull()
        ->and(swResolve(swDay(3)))->toBe($s->ulid);
})->group('sec-p00-01-b1b2-red');

it('B1 red: resolution uses the Africa/Nairobi business date of a UTC instant (00:30 EAT is the new day)', function (): void {
    $boundary = swDay(1);
    $p = swActive(['effective_to' => $boundary]);
    $s = PlatformFeeConfiguration::factory()->percentage(300)->customerCentric()->active()->create([
        'currency' => 'KES', 'effective_from' => $boundary, 'effective_to' => null,
        'created_by' => swAdmin()->id, 'approved_by' => swAdmin()->id,
    ]);

    // 21:30 UTC on the previous UTC calendar day = 00:30 on the boundary date in Africa/Nairobi.
    $instant = CarbonImmutable::parse($boundary->toDateString().' 00:30', 'Africa/Nairobi')->utc();
    expect($instant->toDateString())->toBe($boundary->subDay()->toDateString())
        ->and(swResolve($instant))->toBe($s->ulid)
        ->and(swResolve(CarbonImmutable::parse($boundary->toDateString().' 23:59', 'Africa/Nairobi')->subDay()->utc()))->toBe($p->ulid);
})->group('sec-p00-01-b1b2-red');

// =========================================================================================================
// B1 proposal
// =========================================================================================================

it('B1: the proposal records the authenticated maker and ignores every spoofed server-owned field', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $p = swActive();
    $other = swActive(['currency' => 'USD']);

    $response = swPropose($a, $p->ulid, [
        'status' => 'active', 'created_by' => $c->id, 'approved_by' => $c->id, 'approved_at' => now()->toIso8601String(),
        'version' => 99, 'predecessor_id' => $other->ulid, 'predecessor_prior_effective_to' => '2099-01-01',
    ])->assertCreated();

    $s = swRow((string) $response->json('data.id'));
    expect($s->status->value)->toBe('draft')
        ->and($s->created_by)->toBe($a->id)
        ->and($s->approved_by)->toBeNull()
        ->and($s->approved_at)->toBeNull()
        ->and($s->version)->toBe(1)
        ->and($s->predecessor_id)->toBe($p->id)
        ->and($s->predecessor_prior_effective_to)->toBeNull()
        ->and($response->json('data.predecessor_id'))->toBe($p->ulid)
        ->and($response->json('data'))->not->toHaveKey('created_by')
        ->and($response->json('data'))->not->toHaveKey('approved_by');

    $audit = AuditLog::query()->where('action', 'platform_fee.configuration_created')->sole();
    expect($audit->actor_id)->toBe($a->id)
        ->and($audit->context['origin'] ?? null)->toBe('successor_proposal')
        ->and($audit->context['predecessor_configuration_id'] ?? null)->toBe($p->ulid);
});

it('B1: a proposal has no effect on resolution, invoices, ledger, adjustments, disputes or rollups', function (): void {
    $p = swActive();
    PlatformFeeLedgerEntry::factory()->create(['effective_configuration_id' => $p->id]);
    $finance = swFinance();

    swPropose(swAdmin(), $p->ulid, ['percentage_basis_points' => 5000])->assertCreated();
    swPropose(swAdmin(), $p->ulid, ['percentage_basis_points' => 7000, 'effective_from' => swDay(30)->toDateString()])->assertCreated();

    expect(swFinance())->toBe($finance)
        ->and(swResolve(swDay()))->toBe($p->ulid)
        ->and(swResolve(swDay(30)))->toBe($p->ulid)
        ->and(swResolve(swDay(), BillingMode::FixedAmount))->toBeNull();
});

it('B1: a proposal requires the predecessor to be the active version (existing 422 precedence)', function (string $state): void {
    $p = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->{$state}()->create([
        'currency' => 'KES', 'effective_from' => swDay(-30), 'effective_to' => null, 'created_by' => swAdmin()->id,
    ]);

    swPropose(swAdmin(), $p->ulid)->assertStatus(422)->assertJsonPath('error.code', 'invalid_state_transition');

    expect(PlatformFeeConfiguration::query()->count())->toBe(1);
})->with(['draft', 'superseded', 'cancelled']);

it('B1: a proposal keeps the predecessor scope and a start date inside its window and not in the past', function (array $overrides, string $field): void {
    $p = swActive(['effective_from' => swDay(-10), 'effective_to' => swDay(60)]);

    swPropose(swAdmin(), $p->ulid, $overrides)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonStructure(['error' => ['fields' => [$field]]]);

    expect(PlatformFeeConfiguration::query()->count())->toBe(1);
})->with([
    'different billing mode' => [['billing_mode' => 'fixed_amount_plus_percentage_on_merchant_client_invoice', 'fixed_component_minor' => 100], 'billing_mode'],
    'different currency' => [['currency' => 'USD'], 'currency'],
    'backdated start' => [['effective_from' => swDay(-1)->toDateString()], 'effective_from'],
    'start after predecessor end' => [['effective_from' => swDay(61)->toDateString()], 'effective_from'],
]);

it('B1: a proposal cannot start on or before the predecessor start', function (): void {
    $p = swActive(['effective_from' => swDay()]);

    swPropose(swAdmin(), $p->ulid, ['effective_from' => swDay()->toDateString()])
        ->assertStatus(422)->assertJsonStructure(['error' => ['fields' => ['effective_from']]]);
});

// =========================================================================================================
// B1 maker/checker and authority
// =========================================================================================================

it('B1: the maker cannot approve their own proposal; a distinct checker can, with true attribution', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $p = swActive();
    $s = (string) swPropose($a, $p->ulid, ['effective_from' => swDay(5)->toDateString()])->json('data.id');

    swApprove($a, $s, 1)->assertForbidden()->assertJsonPath('error.code', 'maker_is_checker');
    test()->flushSession();
    swApprove($a, $s, 1)->assertForbidden()->assertJsonPath('error.code', 'maker_is_checker');
    expect(swRow($s)->status->value)->toBe('draft')->and(swRow($p->ulid)->effective_to)->toBeNull();

    swApprove($c, $s, 1)->assertOk()->assertJsonPath('data.status', 'scheduled');

    $row = swRow($s);
    $audit = AuditLog::query()->where('action', 'platform_fee.configuration_approved')->sole();
    expect($row->created_by)->toBe($a->id)
        ->and($row->approved_by)->toBe($c->id)
        ->and($row->approved_at)->not->toBeNull()
        ->and($audit->actor_id)->toBe($c->id)
        ->and($audit->context['version'] ?? null)->toBe(1)
        ->and($audit->context['predecessor_configuration_id'] ?? null)->toBe($p->ulid)
        ->and($audit->context['predecessor_effective_to_after'] ?? null)->toBe(swDay(5)->toDateString());
});

it('B1: keeps the existing access boundaries on propose and approve', function (): void {
    $p = swActive();
    $s = (string) swPropose(swAdmin(), $p->ulid)->assertCreated()->json('data.id');
    $isolate = static function (): void {
        app('auth')->forgetGuards();
        test()->flushSession();
    };
    $routes = [
        ["/api/v1/platform/billing/platform-fee-configurations/{$p->ulid}/supersede", swTerms()],
        ["/api/v1/platform/billing/platform-fee-configurations/{$s}/approve", ['change_reason' => 'x approval', 'expected_version' => 1]],
    ];

    foreach ($routes as [$route, $body]) {
        $isolate();
        test()->statefulMfa()->postJson($route, $body, swIdem())->assertUnauthorized();

        $isolate();
        $merchant = User::factory()->create(['is_platform_staff' => false]);
        confirmedTotp($merchant);
        test()->statefulMfa(now()->getTimestamp())->actingAs($merchant, 'sanctum')->postJson($route, $body, swIdem())->assertForbidden();

        $isolate();
        test()->statefulMfa()->actingAs(swAdmin(), 'sanctum')->postJson($route, $body, swIdem())->assertForbidden();

        $isolate();
        test()->statefulMfa(now()->subHours(2)->getTimestamp())->actingAs(swAdmin(), 'sanctum')->postJson($route, $body, swIdem())->assertForbidden();

        $isolate();
        $suspended = User::factory()->suspended()->create(['is_platform_staff' => true]);
        confirmedTotp($suspended);
        test()->statefulMfa(now()->getTimestamp())->actingAs($suspended, 'sanctum')->postJson($route, $body, swIdem())->assertUnauthorized();

        $isolate();
        test()->statefulMfa(now()->getTimestamp())->actingAs(swAdmin(), 'sanctum')->postJson($route, $body)
            ->assertStatus(422)->assertJsonPath('error.code', 'idempotency_key_required');
    }

    expect(PlatformFeeConfiguration::query()->count())->toBe(2)
        ->and(swRow($s)->status->value)->toBe('draft')
        ->and(swRow($p->ulid)->status->value)->toBe('active');
});

it('B1: the domain actions enforce the same rules without HTTP', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $p = swActive();

    $s = app(SupersedePlatformFeeConfiguration::class)->handle($p, swTerms(['effective_from' => swDay(2)->toDateString()]), $a);
    expect($s->status->value)->toBe('draft')->and(swRow($p->ulid)->status->value)->toBe('active');

    try {
        app(ApprovePlatformFeeConfiguration::class)->handle($s, $a, 'self', 1);
        $this->fail('The maker approved their own proposal.');
    } catch (PlatformFeeException $e) {
        expect($e->errorCode())->toBe('maker_is_checker');
    }

    $approved = app(ApprovePlatformFeeConfiguration::class)->handle($s, $c, 'independent', 1);
    expect($approved->status->value)->toBe('scheduled')->and($approved->approved_by)->toBe($c->id);
});

// =========================================================================================================
// B1 effective handover
// =========================================================================================================

it('B1: an immediate successor takes over today and the predecessor is superseded in the same transaction', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $p = swActive();
    $s = (string) swPropose($a, $p->ulid, ['percentage_basis_points' => 300])->json('data.id');

    swApprove($c, $s, 1)->assertOk()->assertJsonPath('data.status', 'active');

    $pred = swRow($p->ulid);
    expect($pred->status->value)->toBe('superseded')
        ->and($pred->effective_to?->toDateString())->toBe(swDay()->toDateString())
        ->and($pred->percentage_basis_points)->toBe(250)
        ->and(swRow($s)->predecessor_prior_effective_to)->toBeNull()
        ->and(swResolve(swDay()))->toBe($s)
        ->and(swAudits('platform_fee.configuration_approved'))->toBe(1)
        ->and(swAudits('platform_fee.configuration_superseded'))->toBe(1)
        ->and(AuditLog::query()->where('action', 'platform_fee.configuration_superseded')->sole()->actor_id)->toBe($c->id);
});

it('B1: a scheduled handover is exact at the Nairobi boundary and the recovery only records it, once', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $p = swActive();
    // Capture the calendar before any time travel (swDay() is relative to the current clock).
    [$eve, $boundary, $late] = [swDay(4), swDay(5), swDay(7)];
    $s = (string) swPropose($a, $p->ulid, ['effective_from' => $boundary->toDateString()])->json('data.id');
    swApprove($c, $s, 1)->assertOk()->assertJsonPath('data.status', 'scheduled');

    // Before the boundary: predecessor; on and after: successor — whether or not bookkeeping has run.
    expect(swResolve($eve))->toBe($p->ulid)->and(swResolve($boundary))->toBe($s);

    $capturedBeforeMidnight = $eve->setTime(20, 59);
    test()->travelTo($capturedBeforeMidnight); // 23:59 EAT, the last minute of the old terms
    Artisan::call('billing:apply-platform-fee-handovers');
    expect(swRow($s)->status->value)->toBe('scheduled')
        ->and(swAudits('platform_fee.configuration_activated'))->toBe(0)
        ->and(swResolve(CarbonImmutable::now()))->toBe($p->ulid);

    test()->travelTo($eve->setTime(21, 0)); // 00:00 EAT on the effective date, still the previous UTC day
    expect(swResolve(CarbonImmutable::now()))->toBe($s);

    // Delayed bookkeeping (two days late) still cannot have opened a gap.
    test()->travelTo($late->setTime(9, 0));
    expect(swResolve(CarbonImmutable::now()))->toBe($s);
    expect(Artisan::call('billing:apply-platform-fee-handovers'))->toBe(0);
    expect(Artisan::call('billing:apply-platform-fee-handovers'))->toBe(0); // idempotent re-run

    $succ = swRow($s);
    $pred = swRow($p->ulid);
    $activated = AuditLog::query()->where('action', 'platform_fee.configuration_activated')->sole();
    $superseded = AuditLog::query()->where('action', 'platform_fee.configuration_superseded')->sole();
    $approval = AuditLog::query()->where('action', 'platform_fee.configuration_approved')->sole();
    expect($succ->status->value)->toBe('active')
        ->and($succ->approved_by)->toBe($c->id)
        ->and($pred->status->value)->toBe('superseded')
        ->and($pred->effective_to?->toDateString())->toBe($boundary->toDateString())
        ->and($activated->actor_id)->toBeNull()
        ->and($activated->context['trigger'] ?? null)->toBe('effective_boundary')
        ->and($activated->context['approval_event_id'] ?? null)->toBe($approval->ulid)
        ->and($activated->context['effective_from'] ?? null)->toBe($boundary->toDateString())
        ->and($activated->context['executed_at'] ?? null)->toBe($late->setTime(9, 0)->utc()->toIso8601String())
        ->and(swResolve($capturedBeforeMidnight))->toBe($p->ulid)
        ->and($superseded->actor_id)->toBeNull()
        ->and($superseded->context['superseded_configuration_id'] ?? null)->toBe($p->ulid)
        ->and($superseded->context['successor_version'] ?? null)->toBe(1)
        ->and($superseded->context['approval_event_id'] ?? null)->toBe($approval->ulid)
        ->and(swResolve(CarbonImmutable::now()))->toBe($s)
        ->and(swAudits('platform_fee.configuration_approved'))->toBe(1);
});

it('F4: a historical row without an approved successor cannot supply a captured fee', function (): void {
    $unlinked = swActive();
    $boundary = swDay();
    DB::table('platform_fee_configurations')->where('id', $unlinked->id)->update([
        'status' => PlatformFeeConfigurationStatus::Superseded->value,
        'effective_to' => $boundary->toDateString(),
    ]);

    expect(swResolve($boundary->subDay()))->toBeNull();
});

it('B1: a bounded predecessor is bounded earlier on approval and restored when the successor is cancelled before effect', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $p = swActive(['effective_to' => swDay(30)]);
    $s = (string) swPropose($a, $p->ulid, ['effective_from' => swDay(10)->toDateString()])->json('data.id');
    swApprove($c, $s, 1)->assertOk();

    expect(swRow($p->ulid)->effective_to?->toDateString())->toBe(swDay(10)->toDateString())
        ->and(swRow($s)->predecessor_prior_effective_to?->toDateString())->toBe(swDay(30)->toDateString());

    swCancel($c, $s)->assertOk()->assertJsonPath('data.status', 'cancelled');

    $audit = AuditLog::query()->where('action', 'platform_fee.configuration_cancelled')->sole();
    expect(swRow($p->ulid)->effective_to?->toDateString())->toBe(swDay(30)->toDateString())
        ->and(swRow($p->ulid)->status->value)->toBe('active')
        ->and(swResolve(swDay(15)))->toBe($p->ulid)
        ->and(swResolve(swDay(30)))->toBeNull()
        ->and($audit->context['predecessor_effective_to_restored'] ?? null)->toBe(swDay(30)->toDateString());
});

// =========================================================================================================
// B1 lifecycle
// =========================================================================================================

it('B1: cancelling an unapproved proposal leaves the predecessor and financial truth untouched', function (): void {
    $p = swActive();
    $before = swSnap($p->ulid);
    $finance = swFinance();
    $s = (string) swPropose(swAdmin(), $p->ulid)->json('data.id');

    swCancel(swAdmin(), $s)->assertOk()->assertJsonPath('data.status', 'cancelled');

    expect(swSnap($p->ulid))->toBe($before)->and(swFinance())->toBe($finance)->and(swResolve(swDay()))->toBe($p->ulid);
});

it('B1: a reviewed scheduled version that has reached its date is in force and cannot be cancelled', function (): void {
    $c = swAdmin();
    $p = swActive();
    $s = (string) swPropose(swAdmin(), $p->ulid, ['effective_from' => swDay(2)->toDateString()])->json('data.id');
    swApprove($c, $s, 1)->assertOk();

    test()->travelTo(swDay(3)->setTime(9, 0));
    test()->flushSession(); // a new working session three days later (the earlier one has expired)
    $before = [swSnap($s), swSnap($p->ulid)];

    swCancel($c, $s)->assertStatus(422)->assertJsonPath('error.code', 'invalid_state_transition');

    expect([swSnap($s), swSnap($p->ulid)])->toBe($before)->and(swResolve(CarbonImmutable::now()))->toBe($s);
});

it('B1: competing proposals — the first approved wins; the other cannot silently replace it', function (): void {
    $c = swAdmin();
    $p = swActive();
    $s1 = (string) swPropose(swAdmin(), $p->ulid, ['effective_from' => swDay(5)->toDateString(), 'percentage_basis_points' => 300])->json('data.id');
    $s2 = (string) swPropose(swAdmin(), $p->ulid, ['effective_from' => swDay(8)->toDateString(), 'percentage_basis_points' => 900])->json('data.id');

    swApprove($c, $s1, 1)->assertOk();
    $before = [swSnap($s2), swSnap($p->ulid)];

    swApprove($c, $s2, 1)->assertStatus(409)->assertJsonPath('error.code', 'conflict');
    swPropose(swAdmin(), $p->ulid, ['effective_from' => swDay(9)->toDateString()])->assertStatus(409)->assertJsonPath('error.code', 'conflict');

    expect([swSnap($s2), swSnap($p->ulid)])->toBe($before)
        ->and(swResolve(swDay(8)))->toBe($s1)
        ->and(swAudits('platform_fee.configuration_approved'))->toBe(1);
});

it('B1: a proposal whose predecessor was already superseded is stale and is not retargeted', function (): void {
    $c = swAdmin();
    $p = swActive();
    $s1 = (string) swPropose(swAdmin(), $p->ulid)->json('data.id');
    $s2 = (string) swPropose(swAdmin(), $p->ulid, ['percentage_basis_points' => 900])->json('data.id');
    swApprove($c, $s1, 1)->assertOk()->assertJsonPath('data.status', 'active');

    swApprove($c, $s2, 1)->assertStatus(409)->assertJsonPath('error.code', 'conflict');

    expect(swRow($s2)->status->value)->toBe('draft')
        ->and(swRow($s2)->predecessor_id)->toBe($p->id)
        ->and(swResolve(swDay()))->toBe($s1);
});

it('B1: the version in force is never cancelled — it is only replaced through an approved successor', function (): void {
    $p = swActive();

    swCancel(swAdmin(), $p->ulid)->assertStatus(422)->assertJsonPath('error.code', 'invalid_state_transition');
    expect(swRow($p->ulid)->status->value)->toBe('active');
});

// =========================================================================================================
// B1 replay, rollback and database integrity
// =========================================================================================================

it('B1: an approval replay returns the original result once; the same key cannot approve a different version', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $ulid = (string) swCreate($a)->json('data.id');
    $key = swIdem();

    $first = swApprove($c, $ulid, 1, $key)->assertOk();
    $replay = swApprove($c, $ulid, 1, $key)->assertOk();
    swApprove($c, $ulid, 2, $key)->assertStatus(409)->assertJsonPath('error.code', 'idempotency_key_reused_with_different_request');

    expect($replay->json('data'))->toBe($first->json('data'))
        ->and(swAudits('platform_fee.configuration_approved'))->toBe(1);
});

it('B1: any failure inside the approval transaction rolls back the predecessor bound, the approval and the audit', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $p = swActive();
    $s = (string) swPropose($a, $p->ulid)->json('data.id');
    $before = [swSnap($s), swSnap($p->ulid)];
    $auditCount = AuditLog::query()->count();

    $real = app(AuditRecorder::class);
    app()->instance(AuditRecorder::class, new class($real) implements AuditRecorder
    {
        public function __construct(private readonly AuditRecorder $inner) {}

        public function record(AuditEvent $event, ?User $actor = null, ?int $merchantId = null, ?int $branchId = null, ?object $subject = null, array $context = []): AuditLog
        {
            if ($event === AuditEvent::PlatformFeeConfigurationSuperseded) {
                throw new RuntimeException('Injected downstream failure.');
            }

            return $this->inner->record($event, $actor, $merchantId, $branchId, $subject, $context);
        }
    });

    expect(fn () => app(ApprovePlatformFeeConfiguration::class)->handle(swRow($s), $c, 'independent', 1))
        ->toThrow(RuntimeException::class, 'Injected downstream failure.');

    expect([swSnap($s), swSnap($p->ulid)])->toBe($before)
        ->and(AuditLog::query()->count())->toBe($auditCount)
        ->and(swResolve(swDay()))->toBe($p->ulid);
});

it('B1: the database refuses a versioned self-approval and a second approved successor even past the actions', function (): void {
    $a = swAdmin();
    $p = swActive();
    $s1 = (string) swPropose($a, $p->ulid, ['effective_from' => swDay(5)->toDateString()])->json('data.id');
    $s2 = (string) swPropose($a, $p->ulid, ['effective_from' => swDay(9)->toDateString()])->json('data.id');

    expect(fn () => DB::transaction(fn () => DB::table('platform_fee_configurations')->where('ulid', $s1)->update([
        'status' => 'scheduled', 'approved_by' => $a->id, 'approved_at' => now(),
    ])))->toThrow(QueryException::class, 'platform_fee_configurations_versioned_maker_checker_check');

    $checker = swAdmin();
    DB::table('platform_fee_configurations')->where('ulid', $p->ulid)->update(['effective_to' => swDay(5)]);
    DB::table('platform_fee_configurations')->where('ulid', $s1)->update(['status' => 'scheduled', 'approved_by' => $checker->id, 'approved_at' => now(), 'effective_to' => swDay(9)]);

    expect(fn () => DB::transaction(fn () => DB::table('platform_fee_configurations')->where('ulid', $s2)->update([
        'status' => 'scheduled', 'approved_by' => $checker->id, 'approved_at' => now(),
    ])))->toThrow(QueryException::class, 'platform_fee_configurations_single_approved_successor');

    expect(swRow($s2)->status->value)->toBe('draft');
});

// =========================================================================================================
// B2 edit ownership
// =========================================================================================================

it('B2: the creator edits their own draft; each edit is a new version with a field-level audit', function (): void {
    $a = swAdmin();
    $ulid = (string) swCreate($a, ['percentage_basis_points' => 250])->json('data.id');

    swEdit($a, $ulid, ['percentage_basis_points' => 260, 'effective_from' => swDay(3)->toDateString()])
        ->assertOk()->assertJsonPath('data.version', 2)->assertJsonPath('data.percentage_basis_points', 260);

    $audit = AuditLog::query()->where('action', 'platform_fee.configuration_updated')->sole();
    expect($audit->actor_id)->toBe($a->id)
        ->and($audit->context['version_before'] ?? null)->toBe(1)
        ->and($audit->context['version'] ?? null)->toBe(2)
        ->and($audit->context['changed_fields'] ?? null)->toBe(['percentage_basis_points', 'effective_from'])
        ->and($audit->context['before']['percentage_basis_points'] ?? null)->toBe(250)
        ->and($audit->context['after']['percentage_basis_points'] ?? null)->toBe(260);
});

it('B2: a checker or another administrator cannot materially edit a proposal by HTTP or by the action', function (): void {
    $a = swAdmin();
    $b = swAdmin();
    $c = swAdmin();
    $p = swActive();
    $s = (string) swPropose($a, $p->ulid)->json('data.id');
    $before = swSnap($s);

    foreach ([$b, $c] as $actor) {
        swEdit($actor, $s, ['percentage_basis_points' => 1])->assertForbidden()->assertJsonPath('error.code', 'permission_denied');
    }

    try {
        app(UpdatePlatformFeeConfigurationDraft::class)->handle(swRow($s), swTerms(['percentage_basis_points' => 1]), $c);
        $this->fail('A checker edited the maker\'s proposal.');
    } catch (PlatformFeeException $e) {
        expect($e->errorCode())->toBe('permission_denied')->and($e->status())->toBe(403);
    }

    expect(swSnap($s))->toBe($before)->and(swAudits('platform_fee.configuration_updated'))->toBe(0);
});

it('B2: an edit cannot change identity, lineage, scope or approval fields', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $p = swActive();
    $other = swActive(['currency' => 'USD']);
    $s = (string) swPropose($a, $p->ulid)->json('data.id');

    swEdit($a, $s, [
        'created_by' => $c->id, 'approved_by' => $c->id, 'status' => 'active', 'version' => 50,
        'predecessor_id' => $other->ulid,
    ])->assertOk();

    $row = swRow($s);
    expect($row->created_by)->toBe($a->id)
        ->and($row->approved_by)->toBeNull()
        ->and($row->status->value)->toBe('draft')
        ->and($row->version)->toBe(2)
        ->and($row->predecessor_id)->toBe($p->id);

    swEdit($a, $s, ['currency' => 'USD'])->assertStatus(422)->assertJsonStructure(['error' => ['fields' => ['currency']]]);
    expect(swRow($s)->currency)->toBe('KES')->and(swRow($s)->version)->toBe(2);
});

// =========================================================================================================
// B2 exact-version review
// =========================================================================================================

it('B2: a stale review is refused; the current version reviewed by a distinct checker is approved', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $p = swActive();
    $s = (string) swPropose($a, $p->ulid, ['percentage_basis_points' => 300])->json('data.id');
    swEdit($a, $s, ['percentage_basis_points' => 310])->assertOk()->assertJsonPath('data.version', 2);

    swApprove($c, $s, 1)->assertStatus(409)->assertJsonPath('error.code', 'conflict');
    expect(swRow($s)->status->value)->toBe('draft')->and(swRow($p->ulid)->effective_to)->toBeNull();

    swApprove($c, $s, 2)->assertOk()->assertJsonPath('data.status', 'active')->assertJsonPath('data.percentage_basis_points', 310);
});

it('B2: two edits inside one clock tick and a change-then-revert still produce distinct versions', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    test()->freezeTime();
    $ulid = (string) swCreate($a, ['percentage_basis_points' => 250])->json('data.id');
    $v1 = swSnap($ulid);

    swEdit($a, $ulid, ['percentage_basis_points' => 900])->assertOk();
    swEdit($a, $ulid, ['percentage_basis_points' => 250])->assertOk()->assertJsonPath('data.version', 3);

    $v3 = swSnap($ulid);
    expect($v3['updated_at'])->toBe($v1['updated_at'])
        ->and($v3['percentage_basis_points'])->toBe($v1['percentage_basis_points']);

    swApprove($c, $ulid, 1)->assertStatus(409);
    swApprove($c, $ulid, 2)->assertStatus(409);
    swApprove($c, $ulid, 3)->assertOk();
});

it('B2: a missing or malformed reviewed version is a validation error and changes nothing', function (mixed $version): void {
    $a = swAdmin();
    $c = swAdmin();
    $ulid = (string) swCreate($a)->json('data.id');
    $before = swSnap($ulid);

    swApprove($c, $ulid, $version)
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonStructure(['error' => ['fields' => ['expected_version']]]);

    expect(swSnap($ulid))->toBe($before);
})->with([
    'missing' => ['__omit__'],
    'null' => [null],
    'string' => ['1'],
    'float' => [1.5],
    'boolean' => [true],
    'zero' => [0],
    'negative' => [-1],
    'array' => [[1]],
]);

it('B2: an idempotent retry of a stale approval stays refused and a fresh review needs a new request', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $ulid = (string) swCreate($a)->json('data.id');
    $key = swIdem();
    swEdit($a, $ulid, ['percentage_basis_points' => 400])->assertOk();

    swApprove($c, $ulid, 1, $key)->assertStatus(409)->assertJsonPath('error.code', 'conflict');
    swApprove($c, $ulid, 1, $key)->assertStatus(409)->assertJsonPath('error.code', 'conflict');
    swApprove($c, $ulid, 2, $key)->assertStatus(409)->assertJsonPath('error.code', 'idempotency_key_reused_with_different_request');
    expect(swRow($ulid)->status->value)->toBe('draft');

    swApprove($c, $ulid, 2)->assertOk();
});

it('B2: the same user in a second session, with spoofed actor fields, is still the maker', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $ulid = (string) swCreate($a)->json('data.id');

    test()->flushSession();
    swApprove($a, $ulid, 1, null, ['approved_by' => $c->id, 'actor_id' => $c->id, 'created_by' => $c->id])
        ->assertForbidden()->assertJsonPath('error.code', 'maker_is_checker');

    expect(swRow($ulid)->status->value)->toBe('draft');
});

// =========================================================================================================
// B2 post-approval and legacy rows
// =========================================================================================================

it('B2: approved scheduled and active versions are never edited in place', function (string $state): void {
    $p = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->{$state}()->create([
        'currency' => 'KES', 'effective_from' => swDay(10), 'effective_to' => null, 'created_by' => ($a = swAdmin())->id,
    ]);
    $before = swSnap($p->ulid);

    swEdit($a, $p->ulid, ['percentage_basis_points' => 999, 'effective_from' => swDay(10)->toDateString()])
        ->assertStatus(422)->assertJsonPath('error.code', 'platform_fee_configuration_not_editable');

    expect(swSnap($p->ulid))->toBe($before);
})->with(['scheduled', 'active']);

it('B2: a legacy draft with unverifiable term authorship is frozen — never edited or approved — but can be withdrawn', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $legacy = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->draft()->create([
        'currency' => 'KES', 'effective_from' => swDay(3), 'effective_to' => null, 'created_by' => $a->id,
    ]);
    DB::table('platform_fee_configurations')->where('id', $legacy->id)->update(['version' => null]);
    $before = swSnap($legacy->ulid);

    swEdit($a, $legacy->ulid, ['effective_from' => swDay(3)->toDateString()])->assertStatus(409)->assertJsonPath('error.code', 'conflict');
    swApprove($c, $legacy->ulid, 1)->assertStatus(409)->assertJsonPath('error.code', 'conflict');
    expect(swSnap($legacy->ulid))->toBe($before);

    $resource = swHttp($c)->getJson("/api/v1/platform/billing/platform-fee-configurations/{$legacy->ulid}")->assertOk();
    expect($resource->json('data.version'))->toBeNull()
        ->and($resource->json('data.capabilities.approvable'))->toBeFalse()
        ->and($resource->json('data.capabilities.editable'))->toBeFalse();

    swCancel($c, $legacy->ulid)->assertOk()->assertJsonPath('data.status', 'cancelled');
    expect(swRow($legacy->ulid)->created_by)->toBe($a->id);
});

it('B2: legacy approved rows keep their history — a legacy active row still governs, a legacy scheduled row is never auto-activated', function (): void {
    $maker = swAdmin();
    // Same-actor approvals as the pre-B1 supersede wrote them (a B4 review finding, not repaired here).
    $active = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->active()->create([
        'currency' => 'KES', 'effective_from' => swDay(-100), 'effective_to' => swDay(2), 'created_by' => $maker->id, 'approved_by' => swAdmin()->id,
    ]);
    $scheduled = PlatformFeeConfiguration::factory()->percentage(900)->customerCentric()->scheduled()->create([
        'currency' => 'KES', 'effective_from' => swDay(2), 'effective_to' => null, 'created_by' => $maker->id, 'approved_by' => swAdmin()->id,
    ]);
    DB::table('platform_fee_configurations')->whereIn('id', [$active->id, $scheduled->id])->update(['version' => null, 'approved_by' => $maker->id]);
    $before = [swSnap($active->ulid), swSnap($scheduled->ulid)];

    expect(swResolve(swDay()))->toBe($active->ulid)
        ->and(swResolve(swDay(2)))->toBeNull();

    test()->travelTo(swDay(3)->setTime(9, 0));
    Artisan::call('billing:apply-platform-fee-handovers');

    expect([swSnap($active->ulid), swSnap($scheduled->ulid)])->toBe($before)
        ->and(swResolve(CarbonImmutable::now()))->toBeNull()
        ->and(swAudits('platform_fee.configuration_activated'))->toBe(0);
});

// =========================================================================================================
// Contract and migration safety
// =========================================================================================================

it('contract: capabilities reflect the viewer — the maker may edit, a distinct checker may approve, nobody sees actor ids', function (): void {
    $a = swAdmin();
    $c = swAdmin();
    $p = swActive();
    $s = (string) swPropose($a, $p->ulid, ['effective_from' => swDay(4)->toDateString()])->json('data.id');

    $asMaker = swHttp($a)->getJson("/api/v1/platform/billing/platform-fee-configurations/{$s}")->assertOk()->json('data');
    $asChecker = swHttp($c)->getJson('/api/v1/platform/billing/platform-fee-configurations?status=draft')->assertOk()->json('data.0');

    expect($asMaker['capabilities'])->toBe(['editable' => true, 'approvable' => false, 'supersedable' => false, 'cancellable' => true])
        ->and($asChecker['capabilities'])->toBe(['editable' => false, 'approvable' => true, 'supersedable' => false, 'cancellable' => true])
        ->and($asChecker['version'])->toBe(1)
        ->and($asChecker['predecessor_id'])->toBe($p->ulid)
        ->and(array_keys($asMaker))->not->toContain('created_by')
        ->and(array_keys($asMaker))->not->toContain('approved_by');

    swApprove($c, $s, 1)->assertOk();
    $scheduled = swHttp($c)->getJson("/api/v1/platform/billing/platform-fee-configurations/{$s}")->json('data.capabilities');
    $pred = swHttp($c)->getJson("/api/v1/platform/billing/platform-fee-configurations/{$p->ulid}")->json('data.capabilities');
    expect($scheduled)->toBe(['editable' => false, 'approvable' => false, 'supersedable' => false, 'cancellable' => true])
        ->and($pred)->toBe(['editable' => false, 'approvable' => false, 'supersedable' => true, 'cancellable' => false]);
});

it('migration: the additive columns, CHECKs and partial unique index exist and leave pre-existing rows unversioned', function (): void {
    $columns = collect(DB::select(
        "SELECT column_name, is_nullable, column_default FROM information_schema.columns WHERE table_name = 'platform_fee_configurations' AND column_name IN ('version','predecessor_id','predecessor_prior_effective_to') ORDER BY column_name"
    ))->keyBy('column_name');
    expect($columns->keys()->all())->toBe(['predecessor_id', 'predecessor_prior_effective_to', 'version'])
        ->and($columns->every(fn ($c) => $c->is_nullable === 'YES'))->toBeTrue()
        ->and((string) $columns['version']->column_default)->toBe('1');

    $constraints = collect(DB::select("SELECT conname FROM pg_constraint WHERE conrelid = 'platform_fee_configurations'::regclass"))->pluck('conname');
    expect($constraints)->toContain('platform_fee_configurations_versioned_maker_checker_check')
        ->toContain('platform_fee_configurations_lineage_versioned_check')
        ->toContain('platform_fee_configurations_not_own_predecessor_check')
        ->toContain('platform_fee_configurations_version_positive_check');

    // Upgrade path: roll the expand back, write rows the way the old schema did (including a same-actor
    // approval and an unattributed draft), re-apply — every pre-existing row stays NULL-version and intact.
    $migration = require database_path('migrations/2026_12_01_000001_add_successor_lineage_and_version_to_platform_fee_configurations.php');
    $migration->down();
    $maker = swAdmin();
    $legacyActive = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->active()->create([
        'currency' => 'KES', 'effective_from' => swDay(-50), 'effective_to' => null, 'created_by' => $maker->id, 'approved_by' => $maker->id,
    ]);
    $legacyDraft = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->draft()->create([
        'currency' => 'USD', 'effective_from' => swDay(5), 'effective_to' => null, 'created_by' => $maker->id,
    ]);
    $before = collect([$legacyActive->id, $legacyDraft->id])->map(fn (int $id) => (array) DB::table('platform_fee_configurations')->find($id))->all();
    $migration->up();

    foreach ([$legacyActive->id, $legacyDraft->id] as $i => $id) {
        $row = (array) DB::table('platform_fee_configurations')->find($id);
        expect($row['version'])->toBeNull()
            ->and($row['predecessor_id'])->toBeNull()
            ->and($row['predecessor_prior_effective_to'])->toBeNull()
            ->and(array_diff_key($row, array_flip(['version', 'predecessor_id', 'predecessor_prior_effective_to'])))->toBe($before[$i]);
    }

    // New rows written after the expand are versioned by default.
    $fresh = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->draft()->create(['currency' => 'EUR', 'effective_from' => swDay(5)]);
    expect(swRow($fresh->ulid)->version)->toBe(1);
});
