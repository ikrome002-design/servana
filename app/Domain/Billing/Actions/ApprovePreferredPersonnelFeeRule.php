<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Billing\Enums\PreferredFeeCalculationType;
use App\Domain\Billing\Enums\PreferredPersonnelFeeRuleStatus as Status;
use App\Domain\Billing\Exceptions\BillingStateException;
use App\Domain\Billing\Exceptions\PreferredPersonnelFeeReviewException as ReviewException;
use App\Domain\Billing\Models\PreferredPersonnelFeeRule as FeeRule;
use App\Domain\Billing\Services\PreferredPersonnelFeeRuleHandover as Handover;
use App\Domain\Billing\Support\PreferredPersonnelFeeRuleAudit as RuleAudit;
use App\Domain\Platform\Services\PlatformServiceLocator;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ApprovePreferredPersonnelFeeRule
{
    public function __construct(
        private readonly Handover $handover,
        private readonly PlatformServiceLocator $services,
    ) {}

    public function handle(FeeRule $rule, User $actor, int $expectedVersion, string $reason): FeeRule
    {
        $this->handover->authorize($actor);

        return DB::transaction(function () use ($rule, $actor, $expectedVersion, $reason): FeeRule {
            $locked = $this->handover->lock($rule);
            $today = Handover::today();
            $start = $locked->effective_from->toDateString();
            $target = $start > $today ? Status::Scheduled : Status::Active;

            if ($locked->status !== Status::Draft) {
                throw BillingStateException::invalidTransition('preferred-personnel fee rule', $locked->status->value, $target->value);
            }

            if ($locked->version === null || $locked->created_by === null) {
                throw ReviewException::unverifiedDraft();
            }

            if ($locked->created_by === $actor->id) {
                throw ReviewException::makerIsChecker();
            }

            if ($locked->version !== $expectedVersion) {
                throw ReviewException::staleVersion();
            }

            if ($start < $today) {
                throw ReviewException::windowPassed();
            }

            if ($locked->calculation_type === PreferredFeeCalculationType::FixedAmount
                && $locked->service_id !== null && $this->services->currencyForId($locked->service_id) !== $locked->currency) {
                throw BillingStateException::preferredFeeCurrencyMismatch();
            }

            $before = RuleAudit::terms($locked);
            $predecessor = $this->handover->predecessor($locked);
            $predecessorBefore = null;
            if ($predecessor !== null) {
                $predecessorBefore = RuleAudit::terms($predecessor);
                $this->handover->boundPredecessor($predecessor, $locked, $today);
            }

            $locked->approved_by = $actor->id;
            $locked->approved_at = now();
            $this->handover->transition($locked, $target);
            $this->handover->record(AuditEvent::PreferredPersonnelFeeRuleApproved, $locked, $actor, $reason, $before, $predecessor, $predecessorBefore);

            if ($predecessor !== null && $target === Status::Active) {
                $this->handover->supersede($predecessor, $locked, $actor, $reason);
            }

            return $locked;
        });
    }
}
