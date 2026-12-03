<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Audit\Contracts\AuditRecorder;
use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Billing\Enums\BillingMode;
use App\Domain\Billing\Enums\CanonicalPlatformFeeTier;
use App\Domain\Billing\Enums\PlatformFeeBasisType;
use App\Domain\Billing\Enums\PlatformFeeConfigurationStatus;
use App\Domain\Billing\Exceptions\PlatformFeeException;
use App\Domain\Billing\Models\PlatformFeeConfiguration;
use App\Domain\Billing\Services\PlatformFeeConfigurationHandover;
use App\Domain\Billing\Services\PlatformFeeConfigurationStateMachine;
use App\Domain\Billing\Support\PlatformFeeConfigurationAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * PROPOSE a successor for an ACTIVE percentage platform-fee configuration (Plan §51, §52, §13.10;
 * Phase 20E; SEC-P00-01 B1, owner amendment 1 December 2026 §5.1). Approved monetary terms are
 * immutable — a change is a new version, never an in-place edit.
 *
 * The maker's request creates ONLY an unapproved `draft` successor linked to its predecessor
 * (`predecessor_id`, `version` 1, `created_by` = the authenticated actor). It carries no approval
 * attribution and has no financial effect: the predecessor is NOT superseded, its window is NOT changed,
 * and no resolver, invoice, ledger or scheduler path selects a draft. A distinct checker approves the
 * exact version ({@see ApprovePlatformFeeConfiguration}); the handover happens at the approved
 * effective date ({@see PlatformFeeConfigurationHandover}).
 *
 * Preconditions: the predecessor is `active` (422 `invalid_state_transition` otherwise — the existing
 * precedence); the successor keeps the predecessor's billing mode and currency and starts today or later,
 * after the predecessor's start and no later than its end (422 `validation_failed`); the predecessor has
 * no other approved replacement (409 `conflict`). Platform-governed (Super-Admin; MFA + fresh step-up).
 * Audits `platform_fee.configuration_created` with the lineage — never a supersede or activation event.
 */
final class SupersedePlatformFeeConfiguration
{
    public function __construct(
        private readonly AuditRecorder $audit,
        private readonly PlatformFeeConfigurationStateMachine $stateMachine,
        private readonly PlatformFeeConfigurationHandover $handover,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(PlatformFeeConfiguration $current, array $data, User $actor): PlatformFeeConfiguration
    {
        return DB::transaction(function () use ($current, $data, $actor): PlatformFeeConfiguration {
            $predecessor = $this->handover->lockScopeThenRow($current);

            // The proposal is only meaningful against the version that is in force (existing 422 precedence).
            $this->stateMachine->ensure($predecessor->status, PlatformFeeConfigurationStatus::Superseded);

            // An approved replacement already exists: propose against that version instead.
            if ($this->handover->hasApprovedSuccessor($predecessor)) {
                throw PlatformFeeException::predecessorChanged();
            }

            $this->handover->validateSuccessorTerms($predecessor, $data);

            $proposal = new PlatformFeeConfiguration;
            $proposal->forceFill([
                'billing_mode' => BillingMode::from((string) $data['billing_mode'])->value,
                'percentage_basis_points' => isset($data['percentage_basis_points']) ? (int) $data['percentage_basis_points'] : null,
                'fixed_component_minor' => isset($data['fixed_component_minor']) ? (int) $data['fixed_component_minor'] : null,
                'tier_behavior' => isset($data['tier_behavior']) ? CanonicalPlatformFeeTier::from((string) $data['tier_behavior'])->value : null,
                'shared_split_basis_points' => isset($data['shared_split_basis_points']) ? (int) $data['shared_split_basis_points'] : null,
                'fee_basis_type' => isset($data['fee_basis_type']) ? PlatformFeeBasisType::from((string) $data['fee_basis_type'])->value : null,
                'currency' => strtoupper((string) $data['currency']),
                'effective_from' => (string) $data['effective_from'],
                'effective_to' => isset($data['effective_to']) ? (string) $data['effective_to'] : null,
                'status' => PlatformFeeConfigurationStatus::Draft->value,
                'created_by' => $actor->id,
                'version' => 1,
                'predecessor_id' => $predecessor->id,
                'change_reason' => (string) $data['change_reason'],
            ])->save();

            $this->audit->record(AuditEvent::PlatformFeeConfigurationCreated, $actor, null, null, $proposal, [
                'configuration_id' => $proposal->ulid,
                'billing_mode' => $proposal->billing_mode->value,
                'currency' => $proposal->currency,
                'percentage_basis_points' => $proposal->percentage_basis_points,
                'tier_behavior' => $proposal->tier_behavior?->value,
                'version' => 1,
                'origin' => 'successor_proposal',
                'change_reason' => PlatformFeeConfigurationAudit::reason($proposal->change_reason),
                'terms' => PlatformFeeConfigurationAudit::terms($proposal),
                'predecessor_configuration_id' => $predecessor->ulid,
                'predecessor_version' => $predecessor->version,
                'effective_from' => $proposal->effective_from->toDateString(),
                'effective_to' => $proposal->effective_to?->toDateString(),
            ]);

            return $proposal;
        });
    }
}
