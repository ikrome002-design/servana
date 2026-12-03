<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Billing\Enums\PlatformFeeConfigurationStatus;
use App\Domain\Billing\Models\PlatformFeeConfiguration;
use App\Domain\Billing\Services\PlatformFeeConfigurationHandover;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Percentage platform-fee configuration payload — the Super-Admin admin view (Plan §51, §52; Phase 20E).
 * Exposes the ULID, billing-mode applicability, basis points, fixed component, tier behaviour, shared
 * split, fee basis, currency, effective window, status, approval timestamp, sanitized reason, the
 * reviewed-content `version` (null for a legacy draft that cannot be approved), the `predecessor_id`
 * ULID a successor proposal replaces, and the capability flags. NEVER exposes internal ids or the
 * created_by/approved_by user ids.
 *
 * Capabilities are UX hints for the VIEWER (SEC-P00-01 B1/B2); the domain actions are authoritative.
 * `editable` — a versioned draft the viewer created; `approvable` — a versioned draft somebody else
 * created; `cancellable` — a draft, or an approved version not yet in force.
 *
 * @mixin PlatformFeeConfiguration
 */
final class PlatformFeeConfigurationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var PlatformFeeConfiguration $config */
        $config = $this->resource;
        $viewerId = $request->user()?->getAuthIdentifier();
        $isDraft = $config->status === PlatformFeeConfigurationStatus::Draft;
        $versioned = $config->version !== null;
        $ownDraft = $viewerId !== null && (int) $config->created_by === (int) $viewerId;
        $inForce = $config->status === PlatformFeeConfigurationStatus::Active
            || app(PlatformFeeConfigurationHandover::class)->isDue($config);

        return [
            'id' => $this->ulid,
            'billing_mode' => $this->billing_mode->value,
            'percentage_basis_points' => $this->percentage_basis_points,
            'fixed_component_minor' => $this->fixed_component_minor,
            'tier_behavior' => $this->tier_behavior === null ? null : $this->tier_behavior->value,
            'shared_split_basis_points' => $this->shared_split_basis_points,
            'fee_basis_type' => $this->fee_basis_type === null ? null : $this->fee_basis_type->value,
            'currency' => $this->currency,
            'effective_from' => $this->effective_from->toDateString(),
            'effective_to' => $this->effective_to === null ? null : $this->effective_to->toDateString(),
            'status' => $this->status->value,
            'version' => $this->version,
            'predecessor_id' => $this->predecessor_id === null ? null : $this->predecessor?->ulid,
            'approved_at' => $this->approved_at === null ? null : $this->approved_at->toIso8601String(),
            'change_reason' => $this->change_reason,
            'capabilities' => [
                'editable' => (bool) ($isDraft && $versioned && $ownDraft),
                'approvable' => (bool) ($isDraft && $versioned && ! $ownDraft),
                'supersedable' => (bool) $inForce,
                'cancellable' => (bool) ($isDraft || ($this->status === PlatformFeeConfigurationStatus::Scheduled && ! $inForce)),
            ],
        ];
    }
}
