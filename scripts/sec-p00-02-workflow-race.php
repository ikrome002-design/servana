<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Auth\Mfa\MfaSession;
use App\Domain\Billing\Actions\ApprovePreferredPersonnelFeeRule;
use App\Domain\Billing\Actions\CancelPreferredPersonnelFeeRule;
use App\Domain\Billing\Actions\EditPreferredPersonnelFeeRuleDraft;
use App\Domain\Billing\Enums\PreferredFeeScope;
use App\Domain\Billing\Exceptions\BillingStateException;
use App\Domain\Billing\Exceptions\PreferredPersonnelFeeReviewException;
use App\Domain\Billing\Models\PreferredPersonnelFeeRule as FeeRule;
use App\Domain\Billing\Queries\ResolveEffectivePreferredPersonnelFee;
use App\Domain\Billing\Services\PreferredPersonnelFeeRuleHandover as Handover;
use App\Domain\Catalogue\Models\Service;
use App\Domain\Invoicing\Models\Invoice;
use App\Domain\Tenancy\TenantContext;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || DB::getDriverName() !== 'pgsql'
    || DB::connection()->getDatabaseName() !== 'secp0002_race'
    || DB::connection()->getConfig('host') !== '127.0.0.1') {
    fwrite(STDERR, "Requires the isolated loopback PostgreSQL database secp0002_race in APP_ENV=testing.\n");
    exit(2);
}

$today = CarbonImmutable::parse('2026-12-09 00:00:00', Handover::TIMEZONE);
Date::setTestNow($today);
$boundary = $today->addDay();
$terms = [
    'calculation_type' => 'percentage',
    'percentage_basis_points' => 250,
    'calculation_basis' => 'service_item_net_amount',
    'effective_from' => $boundary->toDateString(),
    'change_reason' => 'Synthetic reviewed race fixture.',
];

if (($argv[1] ?? '') === 'worker') {
    $job = json_decode($argv[2], true, flags: JSON_THROW_ON_ERROR);
    $pid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
    $rule = FeeRule::query()->findOrFail($job['rule']);
    $actor = User::query()->findOrFail($job['actor']);
    $request = Request::create('/');
    $session = new Store('preferred-fee-race', new ArraySessionHandler(60));
    $session->start();
    app(MfaSession::class)->markVerified($session);
    $request->setLaravelSession($session);
    $app->instance('request', $request);
    Auth::setUser($actor);
    $context = app(TenantContext::class);
    $context->markPlatformStaff();
    $context->setPermissions(['platform.preferred_personnel_fee.manage']);
    if ($job['action'] === 'apply') {
        Date::setTestNow($boundary);
    }

    fwrite(STDOUT, json_encode(['pid' => $pid], JSON_THROW_ON_ERROR)."\n");
    try {
        switch ($job['action']) {
            case 'approve':
                app(ApprovePreferredPersonnelFeeRule::class)->handle($rule, $actor, 1, 'Independent review.');
                break;
            case 'edit':
                app(EditPreferredPersonnelFeeRuleDraft::class)->handle($rule, $terms, $actor, 1);
                break;
            case 'cancel':
                app(CancelPreferredPersonnelFeeRule::class)->handle($rule, $actor, 'Withdraw this proposal.');
                break;
            case 'apply':
                app(Handover::class)->applyDue($rule->scope, $rule->service_id);
                break;
            default:
                throw new LogicException('Unknown synthetic operation.');
        }
        $outcome = 'success';
    } catch (BillingStateException|PreferredPersonnelFeeReviewException $exception) {
        $response = $exception->render($request);
        $outcome = json_decode((string) $response->getContent(), true, flags: JSON_THROW_ON_ERROR)['error']['code'];
    }

    fwrite(STDOUT, json_encode(['outcome' => $outcome], JSON_THROW_ON_ERROR)."\n");
    exit(0);
}

$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};

if (($argv[1] ?? '') === 'schema') {
    Invoice::factory()->issued(50000)->create([
        'preferred_personnel_fee_snapshot_minor' => 5000,
        'total_minor' => 55000,
    ]);
    $invoiceDigest = static fn (): string => (string) DB::scalar(
        "SELECT md5(COALESCE(string_agg(to_jsonb(invoices)::text, ',' ORDER BY id), '')) FROM invoices",
    );
    $beforeInvoices = $invoiceDigest();
    $migration = require __DIR__.'/../database/migrations/2026_12_03_000001_add_review_to_preferred_personnel_fee_rules.php';
    $migration->down();
    $service = Service::factory()->create();
    $actor = User::factory()->create(['is_platform_staff' => true]);
    $legacy = FeeRule::factory()->service($service)->create(['created_by' => $actor->id, 'approved_by' => $actor->id]);
    $legacyBefore = (string) DB::scalar('SELECT to_jsonb(r)::text FROM preferred_personnel_fee_rules r WHERE id = ?', [$legacy->id]);
    $migration->up();
    $legacyAfter = (string) DB::scalar(<<<'SQL'
        SELECT (to_jsonb(r) - ARRAY['version', 'predecessor_id', 'predecessor_revision', 'window_revision', 'predecessor_original_end'])::text
        FROM preferred_personnel_fee_rules r WHERE id = ?
        SQL, [$legacy->id]);
    $assert($legacyBefore === $legacyAfter && $beforeInvoices === $invoiceDigest(), 'Additive upgrade changed existing row or invoice bytes.');
    $assert($legacy->refresh()->version === null && $legacy->approved_by === $actor->id, 'Upgrade re-attributed a legacy approval.');
    $draft = FeeRule::factory()->service($service)->draft()->create(['created_by' => $actor->id, 'version' => 1]);
    try {
        DB::table('preferred_personnel_fee_rules')->where('id', $draft->id)->update([
            'status' => 'active', 'approved_by' => $actor->id, 'approved_at' => now(),
        ]);
        throw new RuntimeException('PostgreSQL accepted same-actor approval metadata.');
    } catch (QueryException $exception) {
        $assert($exception->getCode() === '23514' && str_contains($exception->getMessage(), 'preferred_fee_rule_approval_check'),
            'Database did not reject self-approval through the expected CHECK.');
    }

    echo "Isolated rollback and populated forward upgrade preserved the legacy rule and invoice digest. PostgreSQL rejected same-actor approval metadata.\n";
    exit(0);
}

$run = static function (
    int $serviceId,
    array $jobs,
    ?Closure $duringLock = null,
) use ($assert): array {
    $connection = config('database.default');
    config(['database.connections.pp_observer' => config("database.connections.{$connection}")]);
    $workers = [];
    DB::beginTransaction();
    try {
        app(Handover::class)->lockScope(PreferredFeeScope::Service, $serviceId);
        foreach ($jobs as $label => $job) {
            $pipes = [];
            $process = proc_open(
                [PHP_BINARY, __FILE__, 'worker', json_encode($job, JSON_THROW_ON_ERROR)],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
            );
            $assert(is_resource($process), 'Could not start PostgreSQL worker.');
            stream_set_timeout($pipes[1], 20);
            $workers[$label] = ['process' => $process, 'pipes' => $pipes];
            $ready = json_decode((string) fgets($pipes[1]), true, flags: JSON_THROW_ON_ERROR);
            $workers[$label]['pid'] = $ready['pid'];
        }

        $pids = '{'.implode(',', array_column($workers, 'pid')).'}';
        $blocked = 0;
        $deadline = hrtime(true) + 20_000_000_000;
        do {
            $blocked = (int) DB::connection('pp_observer')->selectOne(
                "SELECT count(*) AS waiting FROM pg_stat_activity WHERE pid = ANY(?::int[]) AND wait_event = 'advisory'",
                [$pids],
            )->waiting;
            if ($blocked < count($jobs)) {
                usleep(10_000);
            }
        } while ($blocked < count($jobs) && hrtime(true) < $deadline);
        $assert($blocked === count($jobs), "Expected all workers to wait for the same PostgreSQL scope lock, observed {$blocked}.");
        $duringLock?->__invoke();
    } finally {
        DB::rollBack();
    }

    $outcomes = [];
    foreach ($workers as $label => ['process' => $process, 'pipes' => $pipes]) {
        $result = fgets($pipes[1]);
        fclose($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        $assert($exit === 0 && $result !== false, "Synthetic {$label} worker failed: {$errors}");
        $outcomes[$label] = json_decode($result, true, flags: JSON_THROW_ON_ERROR)['outcome'];
    }

    return ['blocked' => $blocked, 'outcomes' => $outcomes];
};

$maker = User::factory()->create(['is_platform_staff' => true]);
$checker = User::factory()->create(['is_platform_staff' => true]);
$other = User::factory()->create(['is_platform_staff' => true]);
$job = static fn (string $action, FeeRule $rule, User $actor): array => ['action' => $action, 'rule' => $rule->id, 'actor' => $actor->id];
$draft = static fn (Service $service, User $creator, ?FeeRule $predecessor = null): FeeRule => FeeRule::factory()->service($service)->draft()->create([
    'effective_from' => $boundary->toDateString(),
    'created_by' => $creator->id,
    'version' => 1,
    'predecessor_id' => $predecessor?->id,
    'predecessor_revision' => $predecessor === null ? null : ($predecessor->window_revision ?? 0),
]);
$approvedEvents = static fn (FeeRule $rule): int => AuditLog::query()
    ->where('auditable_type', FeeRule::class)->where('auditable_id', $rule->id)
    ->where('action', 'preferred_personnel_fee_rule.approved')->count();

$results = [];
$service = Service::factory()->create();
$proposal = $draft($service, $maker);
$results['maker_and_checker'] = $race = $run($service->id, [
    'maker' => $job('approve', $proposal, $maker), 'checker' => $job('approve', $proposal, $checker),
]);
$assert($race['outcomes']['checker'] === 'success' && in_array($race['outcomes']['maker'], ['maker_is_checker', 'invalid_state_transition'], true)
    && $proposal->refresh()->approved_by === $checker->id && $approvedEvents($proposal) === 1, 'Maker/checker race failed.');

$service = Service::factory()->create();
$current = FeeRule::factory()->service($service)->create(['effective_from' => $today->subDay()->toDateString(), 'fixed_amount_minor' => 5000]);
$proposal = $draft($service, $maker, $current);
$competing = $draft($service, $other, $current);
$results['competing_successors'] = $race = $run($service->id, [
    'first' => $job('approve', $proposal, $checker), 'second' => $job('approve', $competing, $checker),
]);
$assert(count(array_filter($race['outcomes'], static fn (string $outcome): bool => $outcome === 'success')) === 1
    && in_array('conflict', $race['outcomes'], true) && $approvedEvents($proposal) + $approvedEvents($competing) === 1, 'Competing successor race failed.');
$winner = $race['outcomes']['first'] === 'success' ? $proposal : $competing;

$resolver = app(ResolveEffectivePreferredPersonnelFee::class);
$verifyBoundary = static function () use ($assert, $resolver, $current, $winner, $boundary): void {
    $assert($resolver->rule($current->service_id, $boundary->subSecond())?->id === $current->id, 'Historical capture changed.');
    $assert($resolver->rule($current->service_id, $boundary)?->id === $winner->id, 'Successor missing at boundary.');
};
$results['read_and_bookkeeping'] = $run($service->id, ['apply' => $job('apply', $winner, $checker)], $verifyBoundary);
$verifyBoundary();

$service = Service::factory()->create();
$proposal = $draft($service, $maker);
$results['edit_and_approval'] = $race = $run($service->id, [
    'maker' => $job('edit', $proposal, $maker), 'checker' => $job('approve', $proposal, $checker),
]);
$proposal->refresh();
$assert(
    ($race['outcomes'] === ['maker' => 'success', 'checker' => 'conflict'] && $proposal->version === 2 && $approvedEvents($proposal) === 0)
    || ($race['outcomes'] === ['maker' => 'invalid_state_transition', 'checker' => 'success'] && $proposal->version === 1 && $approvedEvents($proposal) === 1),
    'Edit and approval race failed.',
);

$service = Service::factory()->create();
$current = FeeRule::factory()->service($service)->create(['effective_from' => $today->subDay()->toDateString()]);
$proposal = $draft($service, $maker, $current);
$results['cancel_and_approval'] = $race = $run($service->id, [
    'cancel' => $job('cancel', $proposal, $maker), 'checker' => $job('approve', $proposal, $checker),
]);
$assert($race['outcomes']['cancel'] === 'success' && in_array($race['outcomes']['checker'], ['invalid_state_transition', 'success'], true)
    && $proposal->refresh()->status->value === 'cancelled' && $current->refresh()->effective_to === null
    && $approvedEvents($proposal) === (int) ($race['outcomes']['checker'] === 'success'), 'Cancellation race failed.');

echo json_encode($results, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)."\n";
