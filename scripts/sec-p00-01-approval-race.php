<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| SEC-P00-01 — platform-fee configuration race diagnostic (real PostgreSQL locking)
|--------------------------------------------------------------------------
|
| A PROOF DIAGNOSTIC, not a seeder and not production code. It proves, with genuinely independent
| PostgreSQL connections (one OS process each), that the platform-fee maker/checker workflow cannot be
| raced into a second effective version, a self-approval, an approval of terms the checker did not
| review, or a duplicated handover.
|
| Scenarios (five rounds):
|   maker_vs_checker / maker_vs_two_checkers  — original SEC-P00-01 guard (approval only by a distinct checker)
|   competing_successors                      — B1: two checkers approve two successors of one predecessor
|   edit_vs_approve                           — B2: the creator edits while a checker approves version 1
|   cancel_vs_approve                         — B1: one checker cancels while another approves
|   handover_recovery                         — B1: two recoveries apply the same due handover
|   same_key_edit                             — F1: the duplicate returns while the first edit is blocked
|   invoice_captured_before_handover           — F4: the invoice pauses after capturing its business instant
|
| Method: the coordinator holds a barrier in its own open transaction — a `SELECT ... FOR UPDATE` on the
| contended row, or the (billing_mode, currency) advisory lock every mutating path takes first. Worker
| processes each load their target (a plain read, so the in-memory model is deliberately stale) and call
| the domain action. PostgreSQL reports which workers are blocked before a barrier is released.
| The invoice case alternates the release order of the invoice and handover workers. The same-key
| case confirms that the duplicate exits while its peer is still waiting on the coordinator's row lock.
|
| It runs only against the disposable database named below, never production, never the developer
| database, and never the LUAT-D03 canary. All identities are synthetic factory users.
|
| Usage (in the phase test container):
|   DB_DATABASE=secp0001_race php artisan migrate --force
|   DB_DATABASE=secp0001_race php scripts/sec-p00-01-approval-race.php
*/

use App\Domain\Billing\Actions\ApprovePlatformFeeConfiguration;
use App\Domain\Billing\Actions\CancelPlatformFeeConfiguration;
use App\Domain\Billing\Actions\SupersedePlatformFeeConfiguration;
use App\Domain\Billing\Actions\UpdatePlatformFeeConfigurationDraft;
use App\Domain\Billing\Enums\BillingMode;
use App\Domain\Billing\Exceptions\BillingOverlapException;
use App\Domain\Billing\Exceptions\BillingStateException;
use App\Domain\Billing\Exceptions\PlatformFeeException;
use App\Domain\Billing\Models\PlatformBillingSettings;
use App\Domain\Billing\Models\PlatformFeeConfiguration;
use App\Domain\Billing\Queries\ResolveEffectivePlatformFeeConfiguration;
use App\Domain\Billing\Services\PlatformFeeConfigurationHandover;
use App\Domain\Branches\Models\MerchantBranch;
use App\Domain\Catalogue\Models\Service;
use App\Domain\Clients\Models\Client;
use App\Domain\Hr\Models\StaffProfile;
use App\Domain\Idempotency\Exceptions\RequestInProgressException;
use App\Domain\Invoicing\Actions\CreateInvoiceDraft;
use App\Domain\Invoicing\Actions\FinalizeInvoice;
use App\Domain\Invoicing\Models\Invoice;
use App\Domain\Scheduling\Models\ServiceSession;
use App\Domain\Tenancy\TenantContext;
use App\Http\Middleware\EnsureIdempotentRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = (string) config('database.connections.'.config('database.default').'.database');

if (app()->environment('production') || $database !== 'secp0001_race') {
    fwrite(STDERR, "REFUSED: this diagnostic only runs against the disposable 'secp0001_race' database.\n");
    exit(2);
}

$terms = static fn (string $currency, string $from, int $bps): array => [
    'billing_mode' => 'percentage_on_merchant_client_invoice',
    'percentage_basis_points' => $bps,
    'tier_behavior' => 'customer_centric',
    'fee_basis_type' => 'merchant_client_invoice_service_subtotal',
    'currency' => $currency,
    'effective_from' => $from,
    'change_reason' => 'Synthetic race terms.',
];

$keyedEdit = static function (PlatformFeeConfiguration $draft, User $maker, array $terms, string $key): array {
    app(TenantContext::class)->markPlatformStaff();
    $request = Request::create(
        '/api/v1/platform/billing/platform-fee-configurations/'.$draft->ulid,
        'PATCH',
        server: ['CONTENT_TYPE' => 'application/json', 'HTTP_IDEMPOTENCY_KEY' => $key],
        content: json_encode($terms, JSON_THROW_ON_ERROR),
    );
    $request->setUserResolver(static fn (): User => $maker);
    $middleware = app(EnsureIdempotentRequest::class);
    $response = $middleware->handle($request, static function () use ($draft, $maker, $terms): JsonResponse {
        $updated = app(UpdatePlatformFeeConfigurationDraft::class)->handle($draft, $terms, $maker);

        return new JsonResponse(['version' => $updated->version]);
    }, EnsureIdempotentRequest::RETENTION_STANDARD, EnsureIdempotentRequest::EXECUTION_ATOMIC);

    return [
        'outcome' => 'edited',
        'status' => $response->getStatusCode(),
        'replay' => $response->headers->get('Idempotent-Replay') === 'true',
        'version' => json_decode((string) $response->getContent(), true, flags: JSON_THROW_ON_ERROR)['version'],
    ];
};

$finalize = static function (Invoice $draft, User $actor, string $captured): array {
    Date::setTestNow(CarbonImmutable::parse($captured));
    $paused = false;
    DB::listen(static function (QueryExecuted $query) use ($draft, &$paused): void {
        // FinalizeInvoice has captured the instant and loaded billing settings at this point.
        if (! $paused && str_contains($query->sql, '"platform_billing_settings"')) {
            $paused = true;
            DB::select('SELECT pg_advisory_xact_lock(20851, ?)', [$draft->id]);
        }
    });
    $issued = app(FinalizeInvoice::class)->handle($draft, $actor);

    return [
        'outcome' => 'finalized',
        'paused' => $paused,
        'configuration_id' => $issued->platform_fee_configuration_id,
        'rate' => $issued->platform_fee_rate_bps_snapshot,
        'gross_minor' => $issued->platform_fee_gross_minor,
        'status' => $issued->status->value,
    ];
};

// ---------------------------------------------------------------------------
// Worker mode: run one operation as one actor, report the outcome.
// ---------------------------------------------------------------------------
if (($argv[1] ?? '') === 'worker') {
    $label = (string) $argv[2];
    /** @var array{op:string,actor?:int,config?:int,version?:int,bps?:int,currency?:string,key?:string,invoice?:int,captured?:string} $job */
    $job = json_decode((string) $argv[3], true);
    $pid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
    $stale = isset($job['config']) ? PlatformFeeConfiguration::query()->findOrFail($job['config']) : null;
    $actor = isset($job['actor']) ? User::query()->findOrFail($job['actor']) : null;
    fwrite(STDOUT, json_encode(['event' => 'ready', 'label' => $label, 'backend_pid' => $pid])."\n");
    fflush(STDOUT);

    $started = microtime(true);
    try {
        $outcome = match ($job['op']) {
            'approve' => ['outcome' => 'approved', 'status' => app(ApprovePlatformFeeConfiguration::class)
                ->handle($stale, $actor, "Race approval by {$label}.", (int) $job['version'])->status->value],
            'edit' => ['outcome' => 'edited', 'version' => app(UpdatePlatformFeeConfigurationDraft::class)
                ->handle($stale, $terms($stale->currency, $stale->effective_from->toDateString(), (int) $job['bps']), $actor)->version],
            'keyed_edit' => $keyedEdit($stale, $actor, $terms($stale->currency, $stale->effective_from->toDateString(), (int) $job['bps']), (string) $job['key']),
            'finalize' => $finalize(Invoice::query()->findOrFail($job['invoice']), $actor, (string) $job['captured']),
            'cancel' => ['outcome' => 'cancelled', 'status' => app(CancelPlatformFeeConfiguration::class)
                ->handle($stale, $actor, "Race cancel by {$label}.")->status->value],
            'apply_due' => ['outcome' => 'applied', 'count' => DB::transaction(function () use ($job): int {
                $handover = app(PlatformFeeConfigurationHandover::class);
                $handover->lockScope(BillingMode::PercentageOnMerchantClientInvoice, (string) $job['currency']);

                return count($handover->applyDue(BillingMode::PercentageOnMerchantClientInvoice, (string) $job['currency']));
            })],
        };
    } catch (RequestInProgressException $e) {
        $outcome = ['outcome' => 'denied', 'code' => $e->errorCode(), 'http' => $e->statusCode()];
    } catch (PlatformFeeException $e) {
        $outcome = ['outcome' => 'denied', 'code' => $e->errorCode(), 'http' => $e->status()];
    } catch (BillingStateException|BillingOverlapException $e) {
        $outcome = ['outcome' => 'denied', 'code' => class_basename($e)];
    } catch (Throwable $e) {
        $outcome = ['outcome' => 'error', 'code' => class_basename($e), 'message' => substr($e->getMessage(), 0, 200)];
    }

    fwrite(STDOUT, json_encode(['event' => 'done', 'label' => $label, 'ms' => (int) round((microtime(true) - $started) * 1000)] + $outcome)."\n");
    exit(0);
}

// ---------------------------------------------------------------------------
// Coordinator mode.
// ---------------------------------------------------------------------------
config(['database.connections.observer' => config('database.connections.'.config('database.default'))]);

$today = PlatformFeeConfigurationHandover::todayDate();
$day = static fn (int $offset): string => CarbonImmutable::parse($today)->addDays($offset)->toDateString();

/** A distinct, previously unused synthetic currency keeps every run outside the others' exclusion scope. */
$freshCurrency = static function (): string {
    do {
        $currency = chr(random_int(65, 90)).chr(random_int(65, 90)).chr(random_int(65, 90));
    } while ($currency === 'KES' || PlatformFeeConfiguration::query()->where('currency', $currency)->exists());

    return $currency;
};

/**
 * @param  array{type:string,row?:int,currency?:string,one_finishes_first?:bool,invoice?:int,invoice_first?:bool}  $barrier
 * @param  array<string,array<string,mixed>>  $jobs  label => job
 * @return array{blocked:int,workers:int,results:array<string,array<string,mixed>>}
 */
$race = static function (array $barrier, array $jobs): array {
    $invoice = $barrier['invoice'] ?? null;
    if ($invoice !== null) {
        DB::select('SELECT pg_advisory_lock(20851, ?)', [$invoice]);
    }
    DB::beginTransaction();
    if ($barrier['type'] === 'row') {
        DB::select('SELECT id FROM platform_fee_configurations WHERE id = ? FOR UPDATE', [$barrier['row']]);
    } else {
        app(PlatformFeeConfigurationHandover::class)->lockScope(BillingMode::PercentageOnMerchantClientInvoice, (string) $barrier['currency']);
    }

    $workers = [];
    foreach ($jobs as $label => $job) {
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, __FILE__, 'worker', $label, (string) json_encode($job)],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        $ready = json_decode((string) fgets($pipes[1]), true);
        $workers[$label] = ['process' => $process, 'pipes' => $pipes, 'backend_pid' => $ready['backend_pid'] ?? null];
    }

    $pids = array_values(array_filter(array_column($workers, 'backend_pid')));
    $blocked = 0;
    $oneFinishesFirst = $barrier['one_finishes_first'] ?? false;
    for ($i = 0; $i < 400; $i++) {
        usleep(50_000);
        $state = DB::connection('observer')->selectOne(
            "SELECT count(*) FILTER (WHERE wait_event_type = 'Lock') AS blocked, count(*) AS running FROM pg_stat_activity WHERE pid = ANY(?::int[])",
            ['{'.implode(',', $pids).'}'],
        );
        $blocked = (int) $state->blocked;
        if ($oneFinishesFirst ? ($blocked === 1 && (int) $state->running === 1) : $blocked === count($pids)) {
            break;
        }
    }

    $results = [];
    $collect = static function (array $worker): array {
        $line = (string) stream_get_contents($worker['pipes'][1]);
        $stderr = trim((string) stream_get_contents($worker['pipes'][2]));
        proc_close($worker['process']);

        return json_decode(trim($line), true) ?? ['outcome' => 'no_output', 'stderr' => substr($stderr, 0, 300)];
    };
    if ($invoice === null) {
        DB::commit();
    } elseif ($barrier['invoice_first'] ?? false) {
        DB::select('SELECT pg_advisory_unlock(20851, ?)', [$invoice]);
        $results['invoice'] = $collect($workers['invoice']);
        unset($workers['invoice']);
        DB::commit();
    } else {
        DB::commit();
        $results['handover'] = $collect($workers['handover']);
        unset($workers['handover']);
        DB::select('SELECT pg_advisory_unlock(20851, ?)', [$invoice]);
    }
    foreach ($workers as $label => $worker) {
        $results[$label] = $collect($worker);
    }

    return ['blocked' => $blocked, 'workers' => count($pids), 'results' => $results];
};

// platform_fee.configuration_* events are only ever recorded against configuration rows.
$audits = static fn (string $action, array $ids): int => DB::table('audit_logs')
    ->where('action', $action)->whereIn('auditable_id', $ids)->count();

/** Exactly one approved version (active or scheduled) per probed date — no overlap, no gap. */
$coverage = static function (string $currency, array $dates): array {
    $resolver = app(ResolveEffectivePlatformFeeConfiguration::class);
    $out = [];
    foreach ($dates as $date) {
        $out[$date] = $resolver->find(BillingMode::PercentageOnMerchantClientInvoice, $currency, CarbonImmutable::parse($date))?->ulid;
    }

    return $out;
};

$maker = User::factory()->create(['is_platform_staff' => true]);
$checkerOne = User::factory()->create(['is_platform_staff' => true]);
$checkerTwo = User::factory()->create(['is_platform_staff' => true]);
PlatformBillingSettings::factory()->mode(BillingMode::PercentageOnMerchantClientInvoice)->create([
    'effective_from' => CarbonImmutable::parse($today)->subYear(),
]);

$invoiceDraft = static function () use ($maker): Invoice {
    $branch = MerchantBranch::factory()->create();
    $scope = ['merchant_id' => $branch->merchant_id, 'branch_id' => $branch->id];
    $client = Client::factory()->create($scope);
    $service = Service::factory()->create($scope + [
        'price_minor' => 500000,
        'preferred_personnel_fee_minor' => null,
        'currency' => 'KES',
    ]);
    $staff = StaffProfile::factory()->create(['merchant_id' => $branch->merchant_id, 'primary_branch_id' => $branch->id]);
    $session = ServiceSession::factory()->completed()->create($scope + [
        'client_id' => $client->id,
        'service_id' => $service->id,
        'staff_profile_id' => $staff->id,
        'queue_entry_id' => null,
    ]);

    return app(CreateInvoiceDraft::class)->handle($client, [$session], $maker);
};

$activeOf = static fn (string $currency, int $creator, int $approver): PlatformFeeConfiguration => PlatformFeeConfiguration::factory()
    ->percentage(250)->customerCentric()->active()->create([
        'currency' => $currency, 'effective_from' => CarbonImmutable::parse($today)->subYear(), 'effective_to' => null,
        'created_by' => $creator, 'approved_by' => $approver,
    ]);

$report = [
    'diagnostic' => 'SEC-P00-01 platform-fee configuration races',
    'database' => $database,
    'postgres' => (string) DB::selectOne('SHOW server_version')->server_version,
    'business_date' => $today,
    'runs' => [],
];
$violations = [];
$ordered = static fn (array $jobs, int $round): array => $round % 2 === 0 ? array_reverse($jobs, true) : $jobs;
$check = static function (bool $ok, string $scenario, string $why) use (&$violations): void {
    if (! $ok) {
        $violations[] = "{$scenario}: {$why}";
    }
};

for ($round = 1; $round <= 5; $round++) {
    // --- original guard: maker vs one / two distinct checkers ---------------------------------------
    foreach (['maker_vs_checker' => ['checker_one' => $checkerOne->id], 'maker_vs_two_checkers' => ['checker_one' => $checkerOne->id, 'checker_two' => $checkerTwo->id]] as $name => $checkers) {
        $scenario = "{$name}_{$round}";
        $draft = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->draft()->create([
            'currency' => $freshCurrency(), 'effective_from' => $today, 'effective_to' => null, 'created_by' => $maker->id,
        ]);
        $jobs = ['maker' => ['op' => 'approve', 'actor' => $maker->id, 'config' => $draft->id, 'version' => 1]];
        foreach ($checkers as $label => $id) {
            $jobs[$label] = ['op' => 'approve', 'actor' => $id, 'config' => $draft->id, 'version' => 1];
        }
        $run = $race(['type' => 'row', 'row' => $draft->id], $ordered($jobs, $round));
        $row = $draft->fresh();
        $approved = array_filter($run['results'], static fn (array $r): bool => ($r['outcome'] ?? null) === 'approved');
        $report['runs'][] = ['scenario' => $scenario] + $run + ['final_status' => $row?->status->value, 'creator_is_approver' => $row?->approved_by === $maker->id, 'approved_audits' => $audits('platform_fee.configuration_approved', [$draft->id])];
        $check($run['blocked'] === $run['workers'], $scenario, 'not every worker was blocked before release');
        // The maker is always denied: maker_is_checker while the draft is open, or the existing
        // invalid-state precedence once a checker's approval has already committed.
        $check(in_array($run['results']['maker']['code'] ?? null, ['maker_is_checker', 'BillingStateException'], true), $scenario, 'the maker was not denied');
        $check(count($approved) === 1 && $row?->status->value === 'active' && $row->approved_by !== $maker->id, $scenario, 'expected exactly one distinct-checker approval');
        $check($audits('platform_fee.configuration_approved', [$draft->id]) === 1, $scenario, 'expected exactly one approval audit');
    }

    // --- B1: competing successors of one predecessor -------------------------------------------------
    $scenario = "competing_successors_{$round}";
    $currency = $freshCurrency();
    $p = $activeOf($currency, $checkerOne->id, $checkerTwo->id);
    $s1 = app(SupersedePlatformFeeConfiguration::class)->handle($p, $terms($currency, $day(5), 300), $maker);
    $s2 = app(SupersedePlatformFeeConfiguration::class)->handle($p, $terms($currency, $day(8), 900), $maker);
    $run = $race(['type' => 'scope', 'currency' => $currency], $ordered([
        'checker_one_s1' => ['op' => 'approve', 'actor' => $checkerOne->id, 'config' => $s1->id, 'version' => 1],
        'checker_two_s2' => ['op' => 'approve', 'actor' => $checkerTwo->id, 'config' => $s2->id, 'version' => 1],
    ], $round));
    $approved = array_filter($run['results'], static fn (array $r): bool => ($r['outcome'] ?? null) === 'approved');
    $winner = PlatformFeeConfiguration::query()->whereIn('id', [$s1->id, $s2->id])->where('status', 'scheduled')->get();
    $pFresh = $p->fresh();
    $cov = $coverage($currency, [$day(0), $day(4), $day(5), $day(7), $day(8), $day(30)]);
    $report['runs'][] = ['scenario' => $scenario] + $run + ['winner' => $winner->pluck('ulid')->all(), 'predecessor_effective_to' => $pFresh?->effective_to?->toDateString(), 'coverage' => $cov];
    $check($run['blocked'] === $run['workers'], $scenario, 'not every worker was blocked before release');
    $check(count($approved) === 1 && $winner->count() === 1, $scenario, 'expected exactly one approved successor');
    $check(count(array_filter($run['results'], static fn (array $r): bool => ($r['code'] ?? null) === 'conflict')) === 1, $scenario, 'the losing approval was not refused with conflict');
    $check($pFresh?->status->value === 'active' && $pFresh->effective_to?->toDateString() === $winner->first()?->effective_from->toDateString(), $scenario, 'predecessor not bounded exactly at the winner start');
    $check(! in_array(null, $cov, true) && $cov[$day(0)] === $p->ulid && $cov[$day(30)] === $winner->first()?->ulid, $scenario, 'coverage gap or wrong version');
    $check($audits('platform_fee.configuration_approved', [$s1->id, $s2->id]) === 1, $scenario, 'expected exactly one approval audit');

    // --- B2: creator edit vs checker approval of version 1 -------------------------------------------
    $scenario = "edit_vs_approve_{$round}";
    $draft = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->draft()->create([
        'currency' => $freshCurrency(), 'effective_from' => $today, 'effective_to' => null, 'created_by' => $maker->id,
    ]);
    $run = $race(['type' => 'row', 'row' => $draft->id], $ordered([
        'maker_edit' => ['op' => 'edit', 'actor' => $maker->id, 'config' => $draft->id, 'bps' => 900],
        'checker_approve_v1' => ['op' => 'approve', 'actor' => $checkerOne->id, 'config' => $draft->id, 'version' => 1],
    ], $round));
    $row = $draft->fresh();
    $report['runs'][] = ['scenario' => $scenario] + $run + ['final_status' => $row?->status->value, 'final_bps' => $row?->percentage_basis_points, 'final_version' => $row?->version];
    $check($run['blocked'] === $run['workers'], $scenario, 'not every worker was blocked before release');
    $editWon = ($run['results']['maker_edit']['outcome'] ?? null) === 'edited';
    $approveWon = ($run['results']['checker_approve_v1']['outcome'] ?? null) === 'approved';
    $check($editWon xor $approveWon, $scenario, 'expected exactly one of edit / approve to succeed');
    $check($approveWon ? ($row?->status->value === 'active' && $row->percentage_basis_points === 250 && $row->version === 1 && ($run['results']['maker_edit']['code'] ?? null) === 'platform_fee_configuration_not_editable')
        : ($row?->status->value === 'draft' && $row->percentage_basis_points === 900 && $row->version === 2 && ($run['results']['checker_approve_v1']['code'] ?? null) === 'conflict'), $scenario, 'approved terms differ from the reviewed version or the loser was not refused');

    // --- B1: cancel vs approve -----------------------------------------------------------------------
    $scenario = "cancel_vs_approve_{$round}";
    $draft = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->draft()->create([
        'currency' => $freshCurrency(), 'effective_from' => $day(3), 'effective_to' => null, 'created_by' => $maker->id,
    ]);
    $run = $race(['type' => 'row', 'row' => $draft->id], $ordered([
        'checker_one_cancel' => ['op' => 'cancel', 'actor' => $checkerOne->id, 'config' => $draft->id],
        'checker_two_approve' => ['op' => 'approve', 'actor' => $checkerTwo->id, 'config' => $draft->id, 'version' => 1],
    ], $round));
    $row = $draft->fresh();
    $approvedFirst = ($run['results']['checker_two_approve']['outcome'] ?? null) === 'approved';
    $report['runs'][] = ['scenario' => $scenario] + $run + ['final_status' => $row?->status->value, 'approved_by_checker_two' => $row?->approved_by === $checkerTwo->id];
    $check($run['blocked'] === $run['workers'], $scenario, 'not every worker was blocked before release');
    // Serialized outcomes only: cancel first ⇒ the approval is refused and nothing is ever approved;
    // approve first ⇒ the not-yet-effective version may then be withdrawn, keeping its attribution.
    $check($approvedFirst
        ? ($row?->status->value === 'cancelled' && $row->approved_by === $checkerTwo->id
            && $audits('platform_fee.configuration_approved', [$draft->id]) === 1 && $audits('platform_fee.configuration_cancelled', [$draft->id]) === 1)
        : ($row?->status->value === 'cancelled' && $row->approved_by === null
            && ($run['results']['checker_two_approve']['code'] ?? null) === 'BillingStateException'
            && $audits('platform_fee.configuration_approved', [$draft->id]) === 0), $scenario, 'inconsistent serialized outcome');

    // --- B1: two recoveries apply the same due handover ----------------------------------------------
    $scenario = "handover_recovery_{$round}";
    $currency = $freshCurrency();
    $p = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->active()->create([
        'currency' => $currency, 'effective_from' => $day(-365), 'effective_to' => $today, 'created_by' => $checkerOne->id, 'approved_by' => $checkerTwo->id,
    ]);
    $s = PlatformFeeConfiguration::factory()->percentage(300)->customerCentric()->scheduled()->create([
        'currency' => $currency, 'effective_from' => $today, 'effective_to' => null, 'created_by' => $maker->id, 'approved_by' => $checkerOne->id,
    ]);
    DB::table('platform_fee_configurations')->where('id', $s->id)->update(['predecessor_id' => $p->id]);
    $before = $coverage($currency, [$day(-1), $day(0), $day(10)]);
    $run = $race(['type' => 'scope', 'currency' => $currency], [
        'recovery_one' => ['op' => 'apply_due', 'currency' => $currency],
        'recovery_two' => ['op' => 'apply_due', 'currency' => $currency],
    ]);
    $counts = array_map(static fn (array $r): int => (int) ($r['count'] ?? -1), $run['results']);
    $after = $coverage($currency, [$day(-1), $day(0), $day(10)]);
    $report['runs'][] = ['scenario' => $scenario] + $run + ['successor_status' => $s->fresh()?->status->value, 'predecessor_status' => $p->fresh()?->status->value, 'coverage_before' => $before, 'coverage_after' => $after];
    $check($run['blocked'] === $run['workers'], $scenario, 'not every worker was blocked before release');
    $check(array_sum($counts) === 1 && min($counts) === 0, $scenario, 'the handover was not applied exactly once');
    $check($s->fresh()?->status->value === 'active' && $p->fresh()?->status->value === 'superseded', $scenario, 'handover not recorded');
    $check($audits('platform_fee.configuration_activated', [$s->id]) === 1 && $audits('platform_fee.configuration_superseded', [$s->id]) === 1, $scenario, 'expected exactly one activation and one supersede audit');
    $check($before[$day(0)] === $s->ulid && $after[$day(0)] === $s->ulid && $after[$day(10)] === $s->ulid, $scenario, 'the bookkeeping changed which terms apply');

    $scenario = "same_key_edit_{$round}";
    $draft = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->draft()->create([
        'currency' => $freshCurrency(), 'effective_from' => $today, 'effective_to' => null, 'created_by' => $maker->id,
    ]);
    $key = (string) Str::uuid();
    $job = ['op' => 'keyed_edit', 'actor' => $maker->id, 'config' => $draft->id, 'bps' => 900, 'key' => $key];
    $run = $race(['type' => 'row', 'row' => $draft->id, 'one_finishes_first' => true], $ordered(['edit_one' => $job, 'edit_two' => $job], $round));
    $replay = $keyedEdit($draft, $maker, $terms($draft->currency, $today, 900), $key);
    $row = $draft->fresh();
    $edited = array_filter($run['results'], static fn (array $result): bool => ($result['outcome'] ?? null) === 'edited' && $result['replay'] === false);
    $refused = array_filter($run['results'], static fn (array $result): bool => ($result['code'] ?? null) === 'request_in_progress' && $result['http'] === 409);
    $auditCount = $audits('platform_fee.configuration_updated', [$draft->id]);
    $report['runs'][] = ['scenario' => $scenario] + $run + ['replay' => $replay, 'final_version' => $row?->version, 'edit_audits' => $auditCount];
    $check($run['workers'] === 2 && $run['blocked'] === 1, $scenario, 'the first edit was not held during the duplicate');
    $check(count($edited) === 1 && count($refused) === 1, $scenario, 'expected one edit and one in-progress refusal');
    $check($replay['replay'] && $replay['status'] === 200 && $replay['version'] === 2 && $row?->version === 2 && $row->percentage_basis_points === 900 && $auditCount === 1, $scenario, 'expected one persisted edit and audit with the exact replay');

    $scenario = "invoice_captured_before_handover_{$round}";
    $offset = -50 + $round * 5;
    $capture = CarbonImmutable::parse($day($offset), PlatformFeeConfigurationHandover::TIMEZONE)->subMinute();
    $predecessor = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->active()->create([
        'currency' => 'KES', 'effective_from' => $day($offset - 2), 'effective_to' => $day($offset),
        'created_by' => $checkerOne->id, 'approved_by' => $checkerTwo->id,
        'approved_at' => $capture->subDays(3),
    ]);
    $successor = PlatformFeeConfiguration::factory()->percentage(300)->customerCentric()->scheduled()->create([
        'currency' => 'KES', 'effective_from' => $day($offset), 'effective_to' => $day($offset + 1),
        'predecessor_id' => $predecessor->id, 'created_by' => $maker->id, 'approved_by' => $checkerOne->id,
        'approved_at' => $capture->subDay(),
    ]);
    $invoice = $invoiceDraft();
    $invoiceFirst = $round % 2 === 0;
    $run = $race(['type' => 'scope', 'currency' => 'KES', 'invoice' => $invoice->id, 'invoice_first' => $invoiceFirst], $ordered([
        'invoice' => ['op' => 'finalize', 'invoice' => $invoice->id, 'actor' => $maker->id, 'captured' => $capture->toIso8601String()],
        'handover' => ['op' => 'apply_due', 'currency' => 'KES'],
    ], $round));
    $issued = $invoice->fresh();
    $auditCount = DB::table('audit_logs')->where('action', 'invoice.finalized')->where('auditable_id', $invoice->id)->count();
    $report['runs'][] = ['scenario' => $scenario, 'invoice_first' => $invoiceFirst, 'invoice_audits' => $auditCount] + $run;
    $check($run['workers'] === 2 && $run['blocked'] === 2, $scenario, 'both workers must reach the lock barrier');
    $check(($run['results']['invoice']['paused'] ?? false) && ($run['results']['handover']['count'] ?? 0) === 1, $scenario, 'the invoice and handover did not complete from the captured instant');
    $check($issued?->status->value === 'issued' && $issued->platform_fee_configuration_id === $predecessor->id && $issued->platform_fee_rate_bps_snapshot === 250 && $issued->platform_fee_gross_minor === 12500 && $auditCount === 1, $scenario, 'the issued invoice must retain the predecessor terms and one finalization audit');
    $check($predecessor->fresh()?->status->value === 'superseded' && $successor->fresh()?->status->value === 'active', $scenario, 'the effective handover must be recorded');
}

$report['violations'] = $violations;
$report['verdict'] = $violations === [] ? 'PASS' : 'FAIL';

fwrite(STDOUT, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
exit($violations === [] ? 0 : 1);
