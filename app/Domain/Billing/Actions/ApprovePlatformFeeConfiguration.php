<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Audit\Contracts\AuditRecorder;
use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Billing\Enums\PlatformFeeConfigurationStatus;
use App\Domain\Billing\Exceptions\BillingOverlapException;
use App\Domain\Billing\Exceptions\BillingStateException;
use App\Domain\Billing\Exceptions\PlatformFeeException;
use App\Domain\Billing\Models\PlatformFeeConfiguration;
use App\Domain\Billing\Services\PlatformFeeConfigurationHandover;
use App\Domain\Billing\Services\PlatformFeeConfigurationStateMachine;
use App\Domain\Billing\Support\PlatformFeeConfigurationAudit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Approve a DRAFT percentage platform-fee configuration (Plan §51, §52; Phase 20E, Increment 6;
 * SEC-P00-01 and owner amendment 1 December 2026 §§5.1–5.2). The target state is derived server-side
 * from `effective_from`: a future window → `scheduled`; a window starting today → `active`. Stamps the
 * distinct checker's approval. Platform-governed (Super-Admin; MFA + fresh step-up).
 *
 * Order inside one transaction (scope advisory lock, then the row, then any predecessor):
 *   1. state — only a `draft` is approvable (422 `invalid_state_transition`); a scheduled version is
 *      already approved and takes effect through the handover, never by a second approval;
 *   2. maker/checker — the persisted, row-locked creator can never approve (403 `maker_is_checker`);
 *   3. exact version — the approval names the version the checker reviewed; a legacy unversioned draft
 *      or any other version fails closed (409 `conflict`) without mutation;
 *   4. date — an effective_from already in the past (Africa/Nairobi) is refused; no retrospective
 *      activation (422 `validation_failed`);
 *   5. successor lineage — the predecessor must still be the active version with no other approved
 *      replacement and must still admit this start date (409 `conflict`); its window is then bounded at
 *      this successor's start (and it is superseded at once when the successor starts today);
 *   6. the DB EXCLUDE / single-approved-successor index / versioned maker ≠ checker CHECK stay final.
 * Audits `platform_fee.configuration_approved` (+ `configuration_superseded` for an immediate handover).
 */
final class ApprovePlatformFeeConfiguration
{
    public function __construct(
        private readonly AuditRecorder $audit,
        private readonly PlatformFeeConfigurationStateMachine $stateMachine,
        private readonly PlatformFeeConfigurationHandover $handover,
    ) {}

    public function handle(PlatformFeeConfiguration $configuration, User $actor, string $changeReason, int $expectedVersion): PlatformFeeConfiguration
    {
        return DB::transaction(function () use ($configuration, $actor, $changeReason, $expectedVersion): PlatformFeeConfiguration {
            // Serialize on the (billing_mode, currency) applicability first, then lock the row, so two
            // concurrent approvals cannot both pass the effective-window checks.
            $locked = $this->handover->lockScopeThenRow($configuration);

            $today = PlatformFeeConfigurationHandover::todayDate();
            $from = $locked->effective_from->toDateString();
            $target = $from > $today ? PlatformFeeConfigurationStatus::Scheduled : PlatformFeeConfigurationStatus::Active;

            $this->stateMachine->ensure($locked->status, $target);
            if ($locked->status !== PlatformFeeConfigurationStatus::Draft) {
                throw BillingStateException::invalidTransition('platform fee configuration', $locked->status->value, $target->value);
            }

            // Maker/checker (SEC-P00-01): compare the trusted authenticated actor with the PERSISTED,
            // row-locked creator — never a request field or a possibly stale in-memory model. Runs after
            // the transition check (so invalid states keep their 422) and before any mutation or audit.
            if ((int) $locked->created_by === (int) $actor->id) {
                throw PlatformFeeException::makerIsChecker();
            }

            // Exact reviewed version (B1 item 3, B2): never approve bytes the checker did not review.
            if ($locked->version === null) {
                throw PlatformFeeException::unverifiedDraft();
            }
            if ($locked->version !== $expectedVersion) {
                throw PlatformFeeException::staleVersion();
            }

            // Late approval fails closed: a now-past start needs a new proposal and a new review.
            if ($from < $today) {
                throw ValidationException::withMessages([
                    'effective_from' => ['The effective date of this configuration has passed. Create a new proposal with today or a later date.'],
                ]);
            }

            $predecessor = $this->boundPredecessor($locked);

            try {
                $locked->forceFill([
                    'status' => $target->value,
                    'approved_by' => $actor->id,
                    'approved_at' => now(),
                    'change_reason' => $changeReason,
                ])->save();
            } catch (QueryException $e) {
                throw $this->translate($e);
            }

            $this->audit->record(AuditEvent::PlatformFeeConfigurationApproved, $actor, null, null, $locked, [
                'configuration_id' => $locked->ulid,
                'new_state' => $target->value,
                'billing_mode' => $locked->billing_mode->value,
                'currency' => $locked->currency,
                'version' => $locked->version,
                'reviewed_version' => $expectedVersion,
                'creator_id' => $locked->createdBy?->ulid,
                'change_reason' => PlatformFeeConfigurationAudit::reason($locked->change_reason),
                'terms' => PlatformFeeConfigurationAudit::terms($locked),
                'effective_from' => $from,
                'effective_to' => $locked->effective_to?->toDateString(),
                'predecessor_configuration_id' => $predecessor?->ulid,
                'predecessor_effective_to_before' => $locked->predecessor_prior_effective_to?->toDateString(),
                'predecessor_effective_to_after' => $predecessor?->effective_to?->toDateString(),
            ]);

            // Immediate handover: the successor governs from today, so the predecessor is superseded now
            // (its window already ends today). A future successor is handed over at its boundary.
            if ($predecessor !== null && $target === PlatformFeeConfigurationStatus::Active) {
                $this->handover->supersede($predecessor, $locked, $actor, 'approval');
            }

            return $locked;
        });
    }

    /**
     * Revalidate and bound the predecessor of a successor proposal under lock (B1 items 3, 5 and 6).
     * Returns null for a configuration that replaces nothing.
     */
    private function boundPredecessor(PlatformFeeConfiguration $successor): ?PlatformFeeConfiguration
    {
        if ($successor->predecessor_id === null) {
            return null;
        }

        /** @var PlatformFeeConfiguration|null $predecessor */
        $predecessor = PlatformFeeConfiguration::query()->whereKey($successor->predecessor_id)->lockForUpdate()->first();

        $from = $successor->effective_from->toDateString();
        if ($predecessor === null
            || $predecessor->status !== PlatformFeeConfigurationStatus::Active
            || $predecessor->billing_mode !== $successor->billing_mode
            || $predecessor->currency !== $successor->currency
            || $this->handover->hasApprovedSuccessor($predecessor, $successor->id)
            || $from <= $predecessor->effective_from->toDateString()
            || ($predecessor->effective_to !== null && $from > $predecessor->effective_to->toDateString())) {
            throw PlatformFeeException::predecessorChanged();
        }

        $successor->forceFill(['predecessor_prior_effective_to' => $predecessor->effective_to?->toDateString()]);

        try {
            $predecessor->forceFill(['effective_to' => $from])->save();
        } catch (QueryException $e) {
            throw $this->translate($e);
        }

        return $predecessor;
    }

    private function translate(QueryException $e): \Throwable
    {
        return match ($e->getCode()) {
            '23P01' => BillingOverlapException::platformFeeConfiguration(),
            '23505' => PlatformFeeException::predecessorChanged(),
            default => $e,
        };
    }
}
