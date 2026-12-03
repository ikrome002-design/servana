<?php

declare(strict_types=1);

namespace App\Domain\Billing\Support;

use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Billing\Models\PlatformFeeConfiguration;
use App\Support\Redaction\Redactor;

final class PlatformFeeConfigurationAudit
{
    public static function reason(string $reason): string
    {
        $reason = mb_substr(trim($reason), 0, 1000);
        $reason = preg_replace([
            '~https?://\S+~i',
            '~\bBearer\s+\S+~i',
            '~\b(?:token|password|secret|api[ _-]?key|payment[ _-]?reference)\s*[=:]\s*\S+~i',
        ], Redactor::REDACTED, $reason) ?? Redactor::REDACTED;

        return app(Redactor::class)->redactString($reason);
    }

    /** @return array{effective_from: string, effective_to: string|null} */
    public static function window(PlatformFeeConfiguration $configuration): array
    {
        return [
            'effective_from' => $configuration->effective_from->toDateString(),
            'effective_to' => $configuration->effective_to?->toDateString(),
        ];
    }

    /** @return array<string, int|string|null> */
    public static function terms(PlatformFeeConfiguration $configuration): array
    {
        return [
            'billing_mode' => $configuration->billing_mode->value,
            'currency' => $configuration->currency,
            'percentage_basis_points' => $configuration->percentage_basis_points,
            'fixed_component_minor' => $configuration->fixed_component_minor,
            'tier_behavior' => $configuration->tier_behavior?->value,
            'shared_split_basis_points' => $configuration->shared_split_basis_points,
            'fee_basis_type' => $configuration->fee_basis_type?->value,
            ...self::window($configuration),
        ];
    }

    public static function approvalEvent(PlatformFeeConfiguration $configuration): ?string
    {
        $approval = AuditLog::query()
            ->where('auditable_type', PlatformFeeConfiguration::class)
            ->where('auditable_id', $configuration->id)
            ->where('action', AuditEvent::PlatformFeeConfigurationApproved->value)
            ->orderByDesc('id')
            ->first();

        return $approval?->ulid;
    }
}
