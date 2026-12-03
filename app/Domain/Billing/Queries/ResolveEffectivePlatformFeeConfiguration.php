<?php

declare(strict_types=1);

namespace App\Domain\Billing\Queries;

use App\Domain\Billing\Enums\BillingMode;
use App\Domain\Billing\Enums\PlatformFeeConfigurationStatus;
use App\Domain\Billing\Exceptions\BillingOverlapException;
use App\Domain\Billing\Exceptions\PlatformFeeException;
use App\Domain\Billing\Models\PlatformFeeConfiguration;
use App\Domain\Billing\Services\PlatformFeeConfigurationHandover;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Resolves the effective percentage platform-fee configuration for a (billing_mode, currency) on a date
 * (Plan §13.10, §51; Phase 20E). The effective config is the APPROVED version whose half-open effective
 * range [effective_from, effective_to) contains the date, for the matching mode + uppercase currency.
 *
 * SEC-P00-01 B1 (owner amendment §5.1 items 2 and 5): "approved version" is a stored `active` row, or
 * a `scheduled` row carrying a reviewed `version` (approved by a distinct checker) whose boundary has
 * been reached. Approval bounds the predecessor's window at the successor's start, and the EXCLUDE
 * constraint keeps active+scheduled windows disjoint, so exactly one version covers any date and the
 * handover does not depend on when the stored-status bookkeeping runs. A superseded row can still
 * cover a captured date when its independently approved successor proves the completed handover.
 * Drafts, cancelled rows and legacy
 * (unversioned) scheduled rows never resolve.
 *
 * The date is the Africa/Nairobi business date of `$onDate` (the documented resolution contract in
 * docs/architecture/state-machines/platform-fee-configuration.md), so a UTC instant late in the UTC day
 * resolves against the same calendar day that approvals and handovers use.
 *
 *   - fixed_amount mode → no configuration is resolved (the engine is inert); returns null via {@see find}.
 *   - a percentage-bearing mode with no effective active config → FAILS CLOSED
 *     ({@see PlatformFeeException::missingConfiguration()}) via {@see require}.
 *
 * Pure, read-only. The caller snapshots the resolved config onto the invoice at finalization; a later
 * config change never recalculates an issued invoice.
 */
final class ResolveEffectivePlatformFeeConfiguration
{
    public function find(BillingMode $mode, string $currency, CarbonInterface $onDate): ?PlatformFeeConfiguration
    {
        if (! $mode->hasPercentageComponent()) {
            return null;
        }

        $date = self::businessDate($onDate);
        $currency = strtoupper($currency);

        // One statement gives the fee row and its successor the same PostgreSQL snapshot.
        $eligible = PlatformFeeConfiguration::query()
            ->where('billing_mode', $mode->value)
            ->where('currency', $currency)
            ->where('effective_from', '<=', $date)
            ->where(function ($query) use ($date): void {
                $query->whereNull('effective_to')->orWhere('effective_to', '>', $date);
            })
            ->whereNotNull('approved_by')
            ->whereNotNull('approved_at')
            ->where(function ($query): void {
                $query->whereNull('version')->orWhereColumn('approved_by', '<>', 'created_by');
            })
            ->where(function ($query): void {
                $query->where('status', PlatformFeeConfigurationStatus::Active->value)
                    ->orWhere(function ($scheduled): void {
                        $scheduled->where('status', PlatformFeeConfigurationStatus::Scheduled->value)->whereNotNull('version');
                    })
                    ->orWhere(function ($historical): void {
                        $historical->where('status', PlatformFeeConfigurationStatus::Superseded->value)
                            ->whereNotNull('effective_to')
                            ->whereExists(function ($successor): void {
                                $successor->selectRaw('1')
                                    ->from('platform_fee_configurations as successor')
                                    ->whereColumn('successor.predecessor_id', 'platform_fee_configurations.id')
                                    ->whereColumn('successor.billing_mode', 'platform_fee_configurations.billing_mode')
                                    ->whereColumn('successor.currency', 'platform_fee_configurations.currency')
                                    ->whereColumn('successor.effective_from', 'platform_fee_configurations.effective_to')
                                    ->where(function ($window): void {
                                        $window->whereNull('successor.predecessor_prior_effective_to')
                                            ->orWhereColumn('successor.predecessor_prior_effective_to', '>=', 'successor.effective_from');
                                    })
                                    ->whereIn('successor.status', [
                                        PlatformFeeConfigurationStatus::Active->value,
                                        PlatformFeeConfigurationStatus::Superseded->value,
                                    ])
                                    ->whereNotNull('successor.version')
                                    ->whereNotNull('successor.approved_at')
                                    ->whereColumn('successor.approved_by', '<>', 'successor.created_by');
                            });
                    });
            })
            ->limit(2)
            ->get();

        if ($eligible->count() > 1) {
            throw BillingOverlapException::platformFeeConfiguration();
        }

        return $eligible->first();
    }

    public function require(BillingMode $mode, string $currency, CarbonInterface $onDate): PlatformFeeConfiguration
    {
        $config = $this->find($mode, $currency, $onDate);

        if ($config === null) {
            throw PlatformFeeException::missingConfiguration($mode->value, strtoupper($currency), self::businessDate($onDate));
        }

        return $config;
    }

    private static function businessDate(CarbonInterface $instant): string
    {
        return CarbonImmutable::instance($instant)->setTimezone(PlatformFeeConfigurationHandover::TIMEZONE)->toDateString();
    }
}
