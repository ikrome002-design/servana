<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Billing\Enums\BillingMode;
use App\Domain\Billing\Enums\PlatformFeeConfigurationStatus;
use App\Domain\Billing\Services\PlatformFeeConfigurationHandover;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Recover due platform-fee configuration handovers (SEC-P00-01 B1; owner amendment 1 December 2026
 * §5.1 items 5–6). For every (billing_mode, currency) with an approved, reviewed `scheduled` version
 * whose Africa/Nairobi effective date has been reached, record `scheduled → active` and supersede the
 * predecessor it replaces, under the scope's advisory lock, one transaction per scope.
 *
 * Bookkeeping only: the resolver already selects such a version by its window, so running late, twice
 * or never cannot change which terms apply to any date. It applies only transitions a distinct checker
 * already approved and never touches a draft, a legacy (unversioned) row, an invoice or the ledger.
 * Idempotent. The same recovery also runs inside every approve/supersede/cancel of that scope.
 *
 * NOT registered in routes/console.php: scheduling it is an operational activation decision outside
 * SEC-P00-01. Exits non-zero if any scope fails (that scope rolls back; others still apply).
 */
final class ApplyDuePlatformFeeHandovers extends Command
{
    protected $signature = 'billing:apply-platform-fee-handovers';

    protected $description = 'Record due, already-approved platform-fee configuration handovers (SEC-P00-01).';

    public function handle(PlatformFeeConfigurationHandover $handover): int
    {
        $today = PlatformFeeConfigurationHandover::todayDate();

        /** @var list<object{billing_mode: string, currency: string}> $scopes */
        $scopes = DB::table('platform_fee_configurations')
            ->select(['billing_mode', 'currency'])
            ->where('status', PlatformFeeConfigurationStatus::Scheduled->value)
            ->whereNotNull('version')
            ->where('effective_from', '<=', $today)
            ->distinct()
            ->orderBy('billing_mode')
            ->orderBy('currency')
            ->get()
            ->all();

        $activated = 0;
        $failures = 0;
        foreach ($scopes as $scope) {
            $mode = BillingMode::from($scope->billing_mode);
            try {
                $activated += DB::transaction(function () use ($handover, $mode, $scope): int {
                    $handover->lockScope($mode, $scope->currency);

                    return count($handover->applyDue($mode, $scope->currency));
                });
            } catch (Throwable $e) {
                $failures++;
                Log::error('platform_fee.handover_failed', [
                    'billing_mode' => $mode->value,
                    'currency' => $scope->currency,
                    'exception' => $e::class,
                ]);
            }
        }

        $this->info("Applied {$activated} due platform-fee handover(s) across ".count($scopes)." scope(s); {$failures} failed.");

        return $failures > 0 ? self::FAILURE : self::SUCCESS;
    }
}
