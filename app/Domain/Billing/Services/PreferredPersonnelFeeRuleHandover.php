<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Audit\Contracts\AuditRecorder;
use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Auth\Exceptions\StepUpRequiredException;
use App\Domain\Auth\Mfa\MfaSession;
use App\Domain\Billing\Enums\PreferredFeeScope;
use App\Domain\Billing\Enums\PreferredPersonnelFeeRuleStatus as Status;
use App\Domain\Billing\Exceptions\BillingOverlapException;
use App\Domain\Billing\Exceptions\BillingStateException;
use App\Domain\Billing\Exceptions\PreferredPersonnelFeeReviewException as ReviewException;
use App\Domain\Billing\Models\PreferredPersonnelFeeRule as FeeRule;
use App\Domain\Billing\Support\PlatformFeeConfigurationAudit;
use App\Domain\Billing\Support\PreferredPersonnelFeeRuleAudit as RuleAudit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use LogicException;

final class PreferredPersonnelFeeRuleHandover
{
    public const TIMEZONE = 'Africa/Nairobi';

    public function __construct(
        private readonly AuditRecorder $audit,
        private readonly PreferredPersonnelFeeRuleStateMachine $stateMachine,
        private readonly MfaSession $mfa,
    ) {}

    public static function today(): string
    {
        return CarbonImmutable::now(self::TIMEZONE)->toDateString();
    }

    public function authorize(User $actor): void
    {
        $authenticated = Auth::user();
        abort_unless($authenticated instanceof User && $authenticated->id === $actor->id
            && $authenticated->is_platform_staff && $authenticated->isActive(), 403);
        Gate::forUser($actor)->authorize('manage', FeeRule::class);

        $request = request();
        if (! $request->hasSession() || ! $this->mfa->isFresh($request->session())) {
            throw new StepUpRequiredException;
        }
    }

    /** All writes take the applicability lock before any row lock. */
    public function lockScope(PreferredFeeScope $scope, ?int $serviceId): void
    {
        DB::select('SELECT pg_advisory_xact_lock(?)', [crc32($scope->value.':'.($serviceId ?? 0))]);
    }

    public function lock(FeeRule $rule): FeeRule
    {
        $this->lockScope($rule->scope, $rule->service_id);
        $locked = FeeRule::query()->whereKey($rule->id)->lockForUpdate()->firstOrFail();

        if ($locked->scope !== $rule->scope || $locked->service_id !== $rule->service_id) {
            throw ReviewException::staleVersion();
        }

        return $locked;
    }

    public function predecessor(FeeRule $successor): ?FeeRule
    {
        if ($successor->predecessor_id === null) {
            return null;
        }

        $predecessor = FeeRule::query()
            ->whereKey($successor->predecessor_id)
            ->where('scope', $successor->scope->value)
            ->where('service_id', $successor->service_id)
            ->lockForUpdate()
            ->first();

        return $predecessor ?? throw ReviewException::predecessorChanged();
    }

    public function canPropose(FeeRule $rule, string $today): bool
    {
        return ($rule->status === Status::Active || ($rule->status === Status::Scheduled && $rule->version !== null))
            && $rule->effective_from->toDateString() <= $today
            && ($rule->effective_to === null || $rule->effective_to->toDateString() > $today);
    }

    public function boundPredecessor(FeeRule $predecessor, FeeRule $successor, string $today): void
    {
        if (! $this->canPropose($predecessor, $today)
            || ($predecessor->window_revision ?? 0) !== $successor->predecessor_revision) {
            throw ReviewException::predecessorChanged();
        }

        $boundary = $successor->effective_from->toDateString();
        if ($boundary <= $predecessor->effective_from->toDateString()
            || ($predecessor->effective_to !== null && $boundary > $predecessor->effective_to->toDateString())) {
            throw BillingOverlapException::preferredFeeRule();
        }

        $successor->predecessor_original_end = $predecessor->effective_to;
        $predecessor->effective_to = $successor->effective_from;
        $predecessor->window_revision = ($predecessor->window_revision ?? 0) + 1;
        $this->save($predecessor);
    }

    public function restorePredecessor(FeeRule $predecessor, FeeRule $successor): void
    {
        if ($predecessor->status !== Status::Active || $predecessor->effective_to?->toDateString() !== $successor->effective_from->toDateString()
            || $predecessor->window_revision !== ($successor->predecessor_revision ?? 0) + 1) {
            throw ReviewException::predecessorChanged();
        }

        $predecessor->effective_to = $successor->predecessor_original_end;
        $predecessor->window_revision++;
        $this->save($predecessor);
    }

    public function save(FeeRule $rule): void
    {
        try {
            $rule->save();
        } catch (QueryException $exception) {
            if ($exception->getCode() === '23P01' || str_contains($exception->getMessage(), 'preferred_fee_rule_one_approved_successor')) {
                throw BillingOverlapException::preferredFeeRule();
            }

            throw $exception;
        }
    }

    public function applyDue(PreferredFeeScope $scope, ?int $serviceId): void
    {
        DB::transaction(function () use ($scope, $serviceId): void {
            $this->lockScope($scope, $serviceId);
            $this->bookkeep($scope, $serviceId, self::today());
        });
    }

    /** Called in a transaction under the same applicability lock as approval and cancellation. */
    public function bookkeep(PreferredFeeScope $scope, ?int $serviceId, string $today): void
    {
        $rules = FeeRule::query()->where('scope', $scope->value)->where('service_id', $serviceId)->whereNotNull('version');

        $due = (clone $rules)->where('status', Status::Scheduled->value)
            ->where('effective_from', '<=', $today)->orderBy('effective_from')->lockForUpdate()->get();
        foreach ($due as $successor) {
            $predecessor = $this->predecessor($successor);
            if ($predecessor !== null && ($predecessor->status !== Status::Active
                || $predecessor->effective_to?->toDateString() !== $successor->effective_from->toDateString())) {
                throw new LogicException('Preferred-personnel fee handover lineage is inconsistent.');
            }

            $before = RuleAudit::terms($successor);
            $this->transition($successor, Status::Active);
            $this->record(AuditEvent::PreferredPersonnelFeeRuleActivated, $successor, null, 'Approved effective boundary reached', $before, $predecessor);

            if ($predecessor !== null) {
                $this->supersede($predecessor, $successor, null, 'Approved effective boundary reached');
            }
        }

        $expired = $rules->where('status', Status::Active->value)->where('effective_to', '<=', $today)->lockForUpdate()->get();
        foreach ($expired as $rule) {
            $before = RuleAudit::terms($rule);
            $this->transition($rule, Status::Expired);
            $this->record(AuditEvent::PreferredPersonnelFeeRuleExpired, $rule, null, 'Effective window ended', $before);
        }
    }

    public function supersede(FeeRule $predecessor, FeeRule $successor, ?User $actor, string $reason): void
    {
        $before = RuleAudit::terms($predecessor);
        $this->transition($predecessor, Status::Superseded);
        $this->record(AuditEvent::PreferredPersonnelFeeRuleSuperseded, $predecessor, $actor, $reason, $before, successor: $successor);
    }

    public function transition(FeeRule $rule, Status $target): void
    {
        $this->stateMachine->ensure($rule->status, $target);
        $rule->status = $target;
        $this->save($rule);
    }

    /**
     * @param  array<string, int|string|null>  $before
     * @param  array<string, int|string|null>|null  $predecessorBefore
     */
    public function record(
        AuditEvent $event,
        FeeRule $rule,
        ?User $actor,
        string $reason,
        array $before = [],
        ?FeeRule $predecessor = null,
        ?array $predecessorBefore = null,
        ?FeeRule $successor = null,
    ): void {
        if (trim($reason) === '') {
            throw BillingStateException::reasonRequired();
        }

        $this->audit->record($event, $actor, null, null, $rule, [
            'rule_id' => $rule->ulid,
            'version' => $rule->version,
            'change_reason' => PlatformFeeConfigurationAudit::reason($reason),
            'before' => $before,
            'after' => RuleAudit::terms($rule),
            'predecessor_before' => $predecessorBefore,
            'predecessor_after' => $predecessor === null ? null : RuleAudit::terms($predecessor),
            'successor_rule_id' => $successor?->ulid,
            'trigger' => $actor === null ? 'effective_boundary' : 'administrator',
        ]);
    }
}
