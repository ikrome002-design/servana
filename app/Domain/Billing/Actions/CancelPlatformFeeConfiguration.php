<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Audit\Contracts\AuditRecorder;
use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Billing\Enums\PlatformFeeConfigurationStatus;
use App\Domain\Billing\Exceptions\BillingOverlapException;
use App\Domain\Billing\Models\PlatformFeeConfiguration;
use App\Domain\Billing\Services\PlatformFeeConfigurationHandover;
use App\Domain\Billing\Services\PlatformFeeConfigurationStateMachine;
use App\Domain\Billing\Support\PlatformFeeConfigurationAudit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Cancel a DRAFT/SCHEDULED percentage platform-fee configuration (Plan §51, §52, §13.10; Phase 20E,
 * Increment 6; `{draft, scheduled} → cancelled`). An `active` configuration is never cancelled — it is
 * replaced by an approved successor. Terminal, non-monetary. Platform-governed (Super-Admin; MFA + fresh
 * step-up). An invalid transition raises `422 invalid_state_transition`. Audits
 * `platform_fee.configuration_cancelled`.
 *
 * SEC-P00-01 B1 (owner amendment §5.1 item 7): cancelling a draft proposal leaves its predecessor and
 * all financial truth untouched. A reviewed `scheduled` version whose effective date has been reached is
 * already in force (the resolver selects it), so it is treated as `active` and cannot be cancelled.
 * Cancelling an approved, not-yet-effective successor restores its predecessor's previously approved
 * window end, so the version in force keeps governing with no gap; it never introduces unapproved terms.
 * Lock order: the (billing_mode, currency) scope, then the row, then the predecessor.
 */
final class CancelPlatformFeeConfiguration
{
    public function __construct(
        private readonly AuditRecorder $audit,
        private readonly PlatformFeeConfigurationStateMachine $stateMachine,
        private readonly PlatformFeeConfigurationHandover $handover,
    ) {}

    public function handle(PlatformFeeConfiguration $configuration, User $actor, string $changeReason): PlatformFeeConfiguration
    {
        return DB::transaction(function () use ($configuration, $actor, $changeReason): PlatformFeeConfiguration {
            $locked = $this->handover->lockScopeThenRow($configuration);

            $this->stateMachine->ensure($locked->status, PlatformFeeConfigurationStatus::Cancelled);

            $wasScheduledSuccessor = $locked->status === PlatformFeeConfigurationStatus::Scheduled && $locked->predecessor_id !== null;
            $previousStatus = $locked->status;
            $previousWindow = PlatformFeeConfigurationAudit::window($locked);

            // Leave the active+scheduled exclusion set first, then widen the predecessor back.
            $locked->forceFill([
                'status' => PlatformFeeConfigurationStatus::Cancelled->value,
                'change_reason' => $changeReason,
            ])->save();

            $restored = $wasScheduledSuccessor ? $this->restorePredecessor($locked) : null;

            $this->audit->record(AuditEvent::PlatformFeeConfigurationCancelled, $actor, null, null, $locked, [
                'configuration_id' => $locked->ulid,
                'version' => $locked->version,
                'change_reason' => PlatformFeeConfigurationAudit::reason($locked->change_reason),
                'previous_state' => $previousStatus->value,
                'new_state' => $locked->status->value,
                'window_before' => $previousWindow,
                'window_after' => PlatformFeeConfigurationAudit::window($locked),
                'predecessor_configuration_id' => $locked->predecessor?->ulid,
                'predecessor_effective_to_before' => $restored === null ? null : $locked->effective_from->toDateString(),
                'predecessor_effective_to_restored' => $restored?->effective_to?->toDateString(),
            ]);

            return $locked;
        });
    }

    private function restorePredecessor(PlatformFeeConfiguration $successor): ?PlatformFeeConfiguration
    {
        /** @var PlatformFeeConfiguration|null $predecessor */
        $predecessor = PlatformFeeConfiguration::query()->whereKey($successor->predecessor_id)->lockForUpdate()->first();

        if ($predecessor === null
            || $predecessor->status !== PlatformFeeConfigurationStatus::Active
            || $predecessor->effective_to?->toDateString() !== $successor->effective_from->toDateString()) {
            return null;
        }

        try {
            $predecessor->forceFill(['effective_to' => $successor->predecessor_prior_effective_to?->toDateString()])->save();
        } catch (QueryException $e) {
            if ($e->getCode() === '23P01') {
                throw BillingOverlapException::platformFeeConfiguration();
            }
            throw $e;
        }

        return $predecessor;
    }
}
