<?php

declare(strict_types=1);

namespace App\Domain\Billing\Queries;

use App\Domain\Billing\Enums\PreferredFeeCalculationType;
use App\Domain\Billing\Enums\PreferredFeeScope;
use App\Domain\Billing\Enums\PreferredPersonnelFeeRuleStatus as Status;
use App\Domain\Billing\Models\PreferredPersonnelFeeRule;
use App\Domain\Billing\Services\PreferredPersonnelFeeRuleHandover;
use App\Domain\Billing\ValueObjects\ResolvedPreferredFee;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use LogicException;

/** Resolve the effective terms for one captured Nairobi business date (Plan §13.10; ADR-005). */
final class ResolveEffectivePreferredPersonnelFee
{
    public function resolve(?int $serviceId, CarbonInterface $onDate, int $basisMinor): ResolvedPreferredFee
    {
        $rule = $this->rule($serviceId, $onDate);

        if ($rule === null) {
            return ResolvedPreferredFee::none();
        }

        return match ($rule->calculation_type) {
            PreferredFeeCalculationType::FixedAmount => ResolvedPreferredFee::fixed(
                (int) $rule->fixed_amount_minor,
                $rule->currency ?? throw new LogicException('The fixed preferred-personnel fee has no currency.'),
            ),
            PreferredFeeCalculationType::Percentage => ResolvedPreferredFee::percentage(
                $this->roundHalfUp($basisMinor, (int) $rule->percentage_basis_points),
            ),
        };
    }

    public function rule(?int $serviceId, CarbonInterface $onDate): ?PreferredPersonnelFeeRule
    {
        $date = $onDate->copy()->setTimezone(PreferredPersonnelFeeRuleHandover::TIMEZONE)->toDateString();
        $rules = $this->effectiveRuleQuery($date)
            ->where(function (Builder $query) use ($serviceId): void {
                $query->where('scope', PreferredFeeScope::PlatformDefault->value);
                if ($serviceId !== null) {
                    $query->orWhere(function (Builder $service) use ($serviceId): void {
                        $service->where('scope', PreferredFeeScope::Service->value)->where('service_id', $serviceId);
                    });
                }
            })
            ->orderByRaw('CASE WHEN scope = ? THEN 0 ELSE 1 END', [PreferredFeeScope::Service->value])
            ->limit(2)
            ->get();
        $selected = $rules->first();
        if ($selected !== null && $selected->scope === $rules->get(1)?->scope) {
            throw new LogicException('Multiple preferred-personnel fee rules govern the same scope and date.');
        }

        return $selected;
    }

    /** @return Builder<PreferredPersonnelFeeRule> */
    private function effectiveRuleQuery(string $date): Builder
    {
        return PreferredPersonnelFeeRule::query()
            ->where(function (Builder $eligible): void {
                $eligible->where('status', Status::Active->value)
                    ->orWhere(function (Builder $approved): void {
                        $approved->whereNotNull('version')->whereNotNull('approved_by')
                            ->whereIn('status', [Status::Scheduled->value, Status::Expired->value]);
                    })
                    ->orWhere(function (Builder $superseded): void {
                        $superseded->where('status', Status::Superseded->value)
                            ->whereExists(function (QueryBuilder $approvedSuccessor): void {
                                $approvedSuccessor->selectRaw('1')
                                    ->from('preferred_personnel_fee_rules as successor')
                                    ->whereColumn('successor.predecessor_id', 'preferred_personnel_fee_rules.id')
                                    ->whereColumn('successor.scope', 'preferred_personnel_fee_rules.scope')
                                    ->whereRaw('successor.service_id IS NOT DISTINCT FROM preferred_personnel_fee_rules.service_id')
                                    ->whereColumn('successor.effective_from', 'preferred_personnel_fee_rules.effective_to')
                                    ->whereNotNull('successor.version')
                                    ->whereNotNull('successor.approved_by')
                                    ->whereIn('successor.status', [Status::Active->value, Status::Scheduled->value, Status::Superseded->value, Status::Expired->value]);
                            });
                    });
            })
            ->where('effective_from', '<=', $date)
            ->where(function (Builder $query) use ($date): void {
                $query->whereNull('effective_to')->orWhere('effective_to', '>', $date);
            });
    }

    /** Round-half-up of basis * basisPoints / 10000 to integer minor units (ADR-005; basis >= 0). */
    private function roundHalfUp(int $basisMinor, int $basisPoints): int
    {
        return intdiv($basisMinor * $basisPoints + 5000, 10000);
    }
}
