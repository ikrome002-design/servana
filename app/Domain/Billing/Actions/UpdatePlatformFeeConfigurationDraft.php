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
use App\Domain\Billing\Support\PlatformFeeConfigurationAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Update a DRAFT percentage platform-fee configuration in place (Plan §51, §52; Phase 20E, Increment 6;
 * SEC-P00-01 B2, owner amendment 1 December 2026 §5.2). Only a `draft` may be edited — once approved,
 * monetary terms are immutable and a change is a new successor proposal, never an in-place edit.
 *
 * Order, against the row-locked persisted state:
 *   1. state — non-draft → 422 `platform_fee_configuration_not_editable` (existing precedence);
 *   2. creator only — the persisted `created_by` must be the authenticated actor (403
 *      `permission_denied`); a checker or another administrator never rewrites a maker's proposal;
 *   3. legacy — an unversioned draft (authorship of its terms unverifiable) is frozen (409 `conflict`);
 *   4. successor scope — a successor keeps its predecessor's billing mode/currency and a valid start
 *      (422 `validation_failed`); the predecessor link itself is never editable.
 * Every accepted edit increments `version`, so an earlier review can no longer approve the new terms.
 * `created_by`, `predecessor_id`, `status` and approval fields are never written here. Platform-governed
 * (Super-Admin; MFA + fresh step-up). Audits `platform_fee.configuration_updated` with the version and
 * the before/after of each changed term.
 */
final class UpdatePlatformFeeConfigurationDraft
{
    /** Terms whose change alters the financial result or the approval meaning. */
    private const MATERIAL = [
        'billing_mode',
        'percentage_basis_points',
        'fixed_component_minor',
        'tier_behavior',
        'shared_split_basis_points',
        'fee_basis_type',
        'currency',
        'effective_from',
        'effective_to',
    ];

    public function __construct(
        private readonly AuditRecorder $audit,
        private readonly PlatformFeeConfigurationHandover $handover,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(PlatformFeeConfiguration $configuration, array $data, User $actor): PlatformFeeConfiguration
    {
        return DB::transaction(function () use ($configuration, $data, $actor): PlatformFeeConfiguration {
            /** @var PlatformFeeConfiguration $locked */
            $locked = PlatformFeeConfiguration::query()->whereKey($configuration->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PlatformFeeConfigurationStatus::Draft) {
                // Approved terms are immutable — only a draft may be edited (propose a successor otherwise).
                throw PlatformFeeException::notEditable($locked->status->value);
            }

            if ((int) $locked->created_by !== (int) $actor->id) {
                throw PlatformFeeException::notCreator();
            }

            if ($locked->version === null) {
                throw PlatformFeeException::unverifiedDraft();
            }

            if ($locked->predecessor_id !== null) {
                /** @var PlatformFeeConfiguration $predecessor */
                $predecessor = PlatformFeeConfiguration::query()->whereKey($locked->predecessor_id)->firstOrFail();
                $this->handover->validateSuccessorTerms($predecessor, $data);
            }

            $before = PlatformFeeConfigurationAudit::terms($locked);
            $previousWindow = PlatformFeeConfigurationAudit::window($locked);

            $locked->forceFill([
                'billing_mode' => BillingMode::from((string) $data['billing_mode'])->value,
                'percentage_basis_points' => isset($data['percentage_basis_points']) ? (int) $data['percentage_basis_points'] : null,
                'fixed_component_minor' => isset($data['fixed_component_minor']) ? (int) $data['fixed_component_minor'] : null,
                'tier_behavior' => isset($data['tier_behavior']) ? CanonicalPlatformFeeTier::from((string) $data['tier_behavior'])->value : null,
                'shared_split_basis_points' => isset($data['shared_split_basis_points']) ? (int) $data['shared_split_basis_points'] : null,
                'fee_basis_type' => isset($data['fee_basis_type']) ? PlatformFeeBasisType::from((string) $data['fee_basis_type'])->value : null,
                'currency' => strtoupper((string) $data['currency']),
                'effective_from' => (string) $data['effective_from'],
                'effective_to' => isset($data['effective_to']) ? (string) $data['effective_to'] : null,
                'change_reason' => (string) $data['change_reason'],
                'version' => $locked->version + 1,
            ])->save();

            $after = PlatformFeeConfigurationAudit::terms($locked);
            $changed = array_values(array_filter(self::MATERIAL, static fn (string $f): bool => $before[$f] !== $after[$f]));

            $this->audit->record(AuditEvent::PlatformFeeConfigurationUpdated, $actor, null, null, $locked, [
                'configuration_id' => $locked->ulid,
                'billing_mode' => $locked->billing_mode->value,
                'currency' => $locked->currency,
                'version_before' => $locked->version - 1,
                'version' => $locked->version,
                'change_reason' => PlatformFeeConfigurationAudit::reason($locked->change_reason),
                'predecessor_configuration_id' => $locked->predecessor?->ulid,
                'window_before' => $previousWindow,
                'window_after' => PlatformFeeConfigurationAudit::window($locked),
                'changed_fields' => $changed,
                'before' => array_intersect_key($before, array_flip($changed)),
                'after' => array_intersect_key($after, array_flip($changed)),
            ]);

            return $locked;
        });
    }
}
