<?php

declare(strict_types=1);

namespace App\Domain\Billing\Support;

use App\Domain\Billing\Models\PreferredPersonnelFeeRule;
use App\Domain\Platform\Services\PlatformServiceLocator;

final class PreferredPersonnelFeeRuleAudit
{
    /** @return array<string, int|string|null> */
    public static function terms(PreferredPersonnelFeeRule $rule): array
    {
        return [
            'rule_id' => $rule->ulid,
            'version' => $rule->version,
            'scope' => $rule->scope->value,
            'service_id' => $rule->service_id === null ? null : app(PlatformServiceLocator::class)->ulidForId($rule->service_id),
            'calculation_type' => $rule->calculation_type->value,
            'fixed_amount_minor' => $rule->fixed_amount_minor,
            'percentage_basis_points' => $rule->percentage_basis_points,
            'currency' => $rule->currency,
            'calculation_basis' => $rule->calculation_basis->value,
            'effective_from' => $rule->effective_from->toDateString(),
            'effective_to' => $rule->effective_to?->toDateString(),
            'status' => $rule->status->value,
            'approved_at' => $rule->approved_at?->toIso8601String(),
        ];
    }
}
