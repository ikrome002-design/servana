<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Audit\Contracts\AuditRecorder;
use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Billing\Enums\BillingMode;
use App\Domain\Billing\Enums\PlatformFeeConfigurationStatus;
use App\Domain\Billing\Exceptions\PlatformFeeException;
use App\Domain\Billing\Models\PlatformFeeConfiguration;
use App\Domain\Billing\Support\PlatformFeeConfigurationAudit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Effective handover for platform-fee configurations (SEC-P00-01 B1; owner amendment §5.1 items 2, 5
 * and 6; Plan §13.10, §51, §52). One place for the rules shared by propose, edit, approve, cancel and
 * the due-transition recovery.
 *
 * Handover model. Approving a successor S of the active predecessor P bounds P's window at
 * S.effective_from (P keeps governing every earlier date) and records P's previous window end on S.
 * The resolver selects the approved version whose half-open window contains the date, so the boundary
 * is exact in Africa/Nairobi business dates whether or not the stored `scheduled → active` /
 * `active → superseded` bookkeeping below has run yet: a late or retried run cannot open a gap or
 * activate early. {@see applyDue()} only ever applies a transition a distinct checker already approved,
 * records it with no human actor (the trigger is the reached boundary), and is idempotent.
 *
 * Lock protocol (every mutating path): the (billing_mode, currency) advisory transaction lock FIRST,
 * then rows (target, then predecessor). Edits of a draft take only that draft's row lock. The database
 * is the final arbiter: EXCLUDE over active+scheduled windows, the single-approved-successor unique
 * index and the versioned maker ≠ checker CHECK.
 */
final class PlatformFeeConfigurationHandover
{
    public const TIMEZONE = 'Africa/Nairobi';

    public function __construct(
        private readonly AuditRecorder $audit,
        private readonly PlatformFeeConfigurationStateMachine $stateMachine,
    ) {}

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfDay();
    }

    /**
     * The Africa/Nairobi business date as `Y-m-d`. Effective dates are calendar dates, so every
     * comparison is made on the date string, never on instants in different timezones.
     */
    public static function todayDate(?CarbonImmutable $today = null): string
    {
        return ($today ?? self::today())->toDateString();
    }

    /** Serialize every effective-set change for one applicability scope (caller's transaction). */
    public function lockScope(BillingMode $mode, string $currency): void
    {
        DB::select('SELECT pg_advisory_xact_lock(?)', [crc32($mode->value.':'.strtoupper($currency))]);
    }

    /**
     * Read a configuration's persisted scope, lock that scope, then lock the row. If a draft edit moved
     * the row to another scope in between, fail closed (the caller's review is stale) instead of taking a
     * second scope lock after a row lock.
     */
    public function lockScopeThenRow(PlatformFeeConfiguration $configuration): PlatformFeeConfiguration
    {
        /** @var PlatformFeeConfiguration $unlocked */
        $unlocked = PlatformFeeConfiguration::query()->whereKey($configuration->id)->firstOrFail();
        $this->lockScope($unlocked->billing_mode, $unlocked->currency);
        $this->applyDue($unlocked->billing_mode, $unlocked->currency);

        /** @var PlatformFeeConfiguration $locked */
        $locked = PlatformFeeConfiguration::query()->whereKey($configuration->id)->lockForUpdate()->firstOrFail();

        if ($locked->billing_mode !== $unlocked->billing_mode || $locked->currency !== $unlocked->currency) {
            throw PlatformFeeException::staleVersion();
        }

        return $locked;
    }

    /**
     * A scheduled row with a reviewed version whose effective_from has been reached is effective now,
     * whatever its stored status says (the resolver already selects it).
     */
    public function isDue(PlatformFeeConfiguration $configuration, ?CarbonImmutable $today = null): bool
    {
        return $configuration->status === PlatformFeeConfigurationStatus::Scheduled
            && $configuration->version !== null
            && $configuration->effective_from->toDateString() <= self::todayDate($today);
    }

    /**
     * Apply every due, previously approved `scheduled → active` handover in one scope, and the matching
     * `active → superseded` of its predecessor. The caller holds the scope lock inside a transaction.
     *
     * @return list<PlatformFeeConfiguration> the configurations activated by this call
     */
    public function applyDue(BillingMode $mode, string $currency, ?CarbonImmutable $today = null): array
    {
        /** @var list<PlatformFeeConfiguration> $due */
        $due = PlatformFeeConfiguration::query()
            ->where('billing_mode', $mode->value)
            ->where('currency', strtoupper($currency))
            ->where('status', PlatformFeeConfigurationStatus::Scheduled->value)
            ->whereNotNull('version')
            ->where('effective_from', '<=', self::todayDate($today))
            ->orderBy('effective_from')
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->all();

        $activated = [];
        foreach ($due as $successor) {
            $this->stateMachine->ensure($successor->status, PlatformFeeConfigurationStatus::Active);

            $predecessor = null;
            if ($successor->predecessor_id !== null) {
                /** @var PlatformFeeConfiguration|null $predecessor */
                $predecessor = PlatformFeeConfiguration::query()->whereKey($successor->predecessor_id)->lockForUpdate()->first();
            }

            $successor->forceFill(['status' => PlatformFeeConfigurationStatus::Active->value])->save();

            $this->audit->record(AuditEvent::PlatformFeeConfigurationActivated, null, null, null, $successor, [
                'configuration_id' => $successor->ulid,
                'version' => $successor->version,
                'approval_event_id' => PlatformFeeConfigurationAudit::approvalEvent($successor),
                'approved_at' => $successor->approved_at?->toIso8601String(),
                'previous_state' => PlatformFeeConfigurationStatus::Scheduled->value,
                'new_state' => $successor->status->value,
                'effective_from' => $successor->effective_from->toDateString(),
                'effective_to' => $successor->effective_to?->toDateString(),
                'executed_at' => now()->utc()->toIso8601String(),
                'predecessor_configuration_id' => $predecessor?->ulid,
                'predecessor_version' => $predecessor?->version,
                'trigger' => 'effective_boundary',
            ]);

            if ($predecessor !== null && $predecessor->status === PlatformFeeConfigurationStatus::Active) {
                // Approval bounded the predecessor exactly at the successor's start; anything else means
                // the lineage is inconsistent and nothing may be guessed.
                if ($predecessor->effective_to?->toDateString() !== $successor->effective_from->toDateString()) {
                    throw new LogicException('Platform-fee handover lineage is inconsistent; refusing to supersede.');
                }
                $this->supersede($predecessor, $successor, null, 'effective_boundary');
            }

            $activated[] = $successor;
        }

        return $activated;
    }

    /** `active → superseded` for a predecessor whose approved successor now governs. */
    public function supersede(PlatformFeeConfiguration $predecessor, PlatformFeeConfiguration $successor, ?User $actor, string $trigger): void
    {
        $this->stateMachine->ensure($predecessor->status, PlatformFeeConfigurationStatus::Superseded);
        $predecessor->forceFill(['status' => PlatformFeeConfigurationStatus::Superseded->value])->save();

        $this->audit->record(AuditEvent::PlatformFeeConfigurationSuperseded, $actor, null, null, $successor, [
            'superseded_configuration_id' => $predecessor->ulid,
            'successor_configuration_id' => $successor->ulid,
            'successor_version' => $successor->version,
            'predecessor_version' => $predecessor->version,
            'approval_event_id' => PlatformFeeConfigurationAudit::approvalEvent($successor),
            'approved_at' => $successor->approved_at?->toIso8601String(),
            'effective_from' => $successor->effective_from->toDateString(),
            'executed_at' => now()->utc()->toIso8601String(),
            'predecessor_window' => PlatformFeeConfigurationAudit::window($predecessor),
            'successor_window' => PlatformFeeConfigurationAudit::window($successor),
            'new_state' => PlatformFeeConfigurationStatus::Active->value,
            'superseded_effective_to' => $predecessor->effective_to?->toDateString(),
            'trigger' => $trigger,
        ]);
    }

    /**
     * Rules a successor's terms must meet against its predecessor (proposal, edit). Scope is the
     * predecessor's (no cross-scope "replacement"); the start lies inside the predecessor's window and
     * strictly after its start (half-open windows cannot be empty); it is today or later (no backdated
     * repricing).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function validateSuccessorTerms(PlatformFeeConfiguration $predecessor, array $data): void
    {
        $errors = [];

        if ((string) $data['billing_mode'] !== $predecessor->billing_mode->value) {
            $errors['billing_mode'] = ['A replacement must keep the billing mode of the configuration it replaces.'];
        }
        if (strtoupper((string) $data['currency']) !== $predecessor->currency) {
            $errors['currency'] = ['A replacement must keep the currency of the configuration it replaces.'];
        }

        $from = CarbonImmutable::parse((string) $data['effective_from'], self::TIMEZONE)->toDateString();
        if ($from < self::todayDate()) {
            $errors['effective_from'] = ['A replacement cannot start in the past. Choose today or a later date.'];
        } elseif ($from <= $predecessor->effective_from->toDateString()) {
            $errors['effective_from'] = ['A replacement must start after the configuration it replaces took effect.'];
        } elseif ($predecessor->effective_to !== null && $from > $predecessor->effective_to->toDateString()) {
            $errors['effective_from'] = ['A replacement must start no later than the end of the configuration it replaces.'];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** True when another approved successor already replaces this predecessor. */
    public function hasApprovedSuccessor(PlatformFeeConfiguration $predecessor, ?int $exceptId = null): bool
    {
        return PlatformFeeConfiguration::query()
            ->where('predecessor_id', $predecessor->id)
            ->whereIn('status', [
                PlatformFeeConfigurationStatus::Scheduled->value,
                PlatformFeeConfigurationStatus::Active->value,
                PlatformFeeConfigurationStatus::Superseded->value,
            ])
            ->when($exceptId !== null, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();
    }
}
