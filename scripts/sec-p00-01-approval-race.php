<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| SEC-P00-01 — platform-fee approval race diagnostic (real PostgreSQL locking)
|--------------------------------------------------------------------------
|
| A PROOF DIAGNOSTIC, not a seeder and not production code. It proves, with genuinely independent
| PostgreSQL connections (one OS process each), that the maker/checker guard in
| ApprovePlatformFeeConfiguration cannot be raced: the creator never obtains an approval, and two
| legitimate distinct checkers produce exactly ONE successful transition and ONE success audit row.
|
| Method: the coordinator takes `SELECT ... FOR UPDATE` on the draft row in its own open transaction
| (the barrier). Worker processes each load the draft (a plain read, so their in-memory model is
| deliberately stale) and call the action, which blocks on its own `lockForUpdate()`. The coordinator
| waits until every worker backend is observed waiting on a lock in `pg_stat_activity`, then commits,
| releasing all of them to contend for the row. Serial calls are never presented as parallelism.
|
| It runs only against the disposable database named below, never production, never the developer
| database, and never the LUAT-D03 canary. All identities are synthetic factory users.
|
| Usage (in the phase test container):
|   DB_DATABASE=secp0001_race php artisan migrate --force
|   DB_DATABASE=secp0001_race php scripts/sec-p00-01-approval-race.php
*/

use App\Domain\Billing\Actions\ApprovePlatformFeeConfiguration;
use App\Domain\Billing\Exceptions\PlatformFeeException;
use App\Domain\Billing\Models\PlatformFeeConfiguration;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$database = (string) config('database.connections.'.config('database.default').'.database');

if (app()->environment('production') || $database !== 'secp0001_race') {
    fwrite(STDERR, "REFUSED: this diagnostic only runs against the disposable 'secp0001_race' database.\n");
    exit(2);
}

// ---------------------------------------------------------------------------
// Worker mode: approve one configuration as one actor, report the outcome.
// ---------------------------------------------------------------------------
if (($argv[1] ?? '') === 'worker') {
    $label = (string) $argv[2];
    $actor = User::query()->findOrFail((int) $argv[3]);
    $stale = PlatformFeeConfiguration::query()->findOrFail((int) $argv[4]);
    $pid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
    fwrite(STDOUT, json_encode(['event' => 'ready', 'label' => $label, 'backend_pid' => $pid])."\n");
    fflush(STDOUT);

    $started = microtime(true);
    try {
        $result = app(ApprovePlatformFeeConfiguration::class)->handle($stale, $actor, "Race approval by {$label}.");
        $outcome = ['outcome' => 'approved', 'status' => $result->status->value];
    } catch (PlatformFeeException $e) {
        $outcome = ['outcome' => 'denied', 'code' => $e->errorCode(), 'http' => $e->status()];
    } catch (Throwable $e) {
        $outcome = ['outcome' => 'denied', 'code' => class_basename($e)];
    }

    fwrite(STDOUT, json_encode(['event' => 'done', 'label' => $label, 'ms' => (int) round((microtime(true) - $started) * 1000)] + $outcome)."\n");
    exit(0);
}

// ---------------------------------------------------------------------------
// Coordinator mode.
// ---------------------------------------------------------------------------
config(['database.connections.observer' => config('database.connections.'.config('database.default'))]);

/**
 * @param  array<string,int>  $actors  label => users.id
 * @return array<string,mixed>
 */
$race = static function (string $scenario, int $makerId, array $actors): array {
    // A distinct, previously unused synthetic currency per run keeps each run (and each re-invocation of
    // this script against the same disposable database) outside the active-window exclusion of others.
    do {
        $currency = chr(random_int(65, 90)).chr(random_int(65, 90)).chr(random_int(65, 90));
    } while ($currency === 'KES' || PlatformFeeConfiguration::query()->where('currency', $currency)->exists());

    $draft = PlatformFeeConfiguration::factory()->percentage(250)->customerCentric()->draft()->create([
        'currency' => $currency, 'effective_from' => today(), 'effective_to' => null, 'created_by' => $makerId,
    ]);

    DB::beginTransaction();
    DB::select('SELECT id FROM platform_fee_configurations WHERE id = ? FOR UPDATE', [$draft->id]);

    $workers = [];
    foreach ($actors as $label => $userId) {
        $pipes = [];
        $process = proc_open(
            [PHP_BINARY, __FILE__, 'worker', $label, (string) $userId, (string) $draft->id],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        $ready = json_decode((string) fgets($pipes[1]), true);
        $workers[$label] = ['process' => $process, 'pipes' => $pipes, 'backend_pid' => $ready['backend_pid'] ?? null];
    }

    $pids = array_values(array_filter(array_column($workers, 'backend_pid')));
    $blocked = 0;
    for ($i = 0; $i < 200 && $blocked < count($pids); $i++) {
        usleep(50_000);
        $blocked = (int) DB::connection('observer')->selectOne(
            "SELECT count(*) AS n FROM pg_stat_activity WHERE wait_event_type = 'Lock' AND pid = ANY(?::int[])",
            ['{'.implode(',', $pids).'}'],
        )->n;
    }

    DB::commit(); // release the barrier: every blocked worker now contends for the row lock

    $results = [];
    foreach ($workers as $label => $worker) {
        $line = (string) stream_get_contents($worker['pipes'][1]);
        $stderr = trim((string) stream_get_contents($worker['pipes'][2]));
        proc_close($worker['process']);
        $results[$label] = json_decode(trim($line), true) ?? ['outcome' => 'no_output', 'stderr' => substr($stderr, 0, 300)];
    }

    $row = $draft->fresh();

    return [
        'scenario' => $scenario,
        'spawn_order' => array_keys($actors),
        'workers_observed_blocked_on_lock_before_release' => $blocked,
        'workers' => count($pids),
        'results' => $results,
        'final_status' => $row?->status->value,
        'approved_by_label' => array_search($row?->approved_by, $actors, true) ?: ($row?->approved_by === null ? null : 'unexpected'),
        'creator_is_approver' => $row?->approved_by === $makerId,
        'success_audit_rows' => DB::table('audit_logs')
            ->where('action', 'platform_fee.configuration_approved')
            ->where('auditable_id', $row?->id)
            ->count(),
    ];
};

$maker = User::factory()->create(['is_platform_staff' => true]);
$checkerOne = User::factory()->create(['is_platform_staff' => true]);
$checkerTwo = User::factory()->create(['is_platform_staff' => true]);

$report = [
    'diagnostic' => 'SEC-P00-01 approval race',
    'database' => $database,
    'postgres' => (string) DB::selectOne('SHOW server_version')->server_version,
    'runs' => [],
];

// PostgreSQL grants queued row locks broadly in arrival order, so the spawn order is alternated per
// round: odd rounds queue the maker first, even rounds queue the checker(s) first.
$ordered = static fn (array $actors, int $round): array => $round % 2 === 0 ? array_reverse($actors, true) : $actors;

for ($round = 1; $round <= 5; $round++) {
    $report['runs'][] = $race("maker_vs_checker_{$round}", $maker->id, $ordered(
        ['maker' => $maker->id, 'checker_one' => $checkerOne->id],
        $round,
    ));
}
for ($round = 1; $round <= 5; $round++) {
    $report['runs'][] = $race("maker_vs_two_checkers_{$round}", $maker->id, $ordered(
        ['maker' => $maker->id, 'checker_one' => $checkerOne->id, 'checker_two' => $checkerTwo->id],
        $round,
    ));
}

$violations = [];
foreach ($report['runs'] as $run) {
    $approved = array_filter($run['results'], static fn (array $r): bool => ($r['outcome'] ?? null) === 'approved');
    if ($run['workers_observed_blocked_on_lock_before_release'] !== $run['workers']) {
        $violations[] = "{$run['scenario']}: not every worker was blocked before release";
    }
    if (($run['results']['maker']['outcome'] ?? null) !== 'denied') {
        $violations[] = "{$run['scenario']}: the maker was not denied";
    }
    if (count($approved) !== 1 || $run['final_status'] !== 'active' || $run['success_audit_rows'] !== 1 || $run['creator_is_approver']) {
        $violations[] = "{$run['scenario']}: expected exactly one distinct-checker approval and one success audit row";
    }
}
$report['violations'] = $violations;
$report['verdict'] = $violations === [] ? 'PASS' : 'FAIL';

fwrite(STDOUT, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
exit($violations === [] ? 0 : 1);
