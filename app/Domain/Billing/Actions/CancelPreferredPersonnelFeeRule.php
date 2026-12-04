<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Billing\Enums\PreferredPersonnelFeeRuleStatus as Status;
use App\Domain\Billing\Exceptions\BillingStateException;
use App\Domain\Billing\Models\PreferredPersonnelFeeRule as FeeRule;
use App\Domain\Billing\Services\PreferredPersonnelFeeRuleHandover as Handover;
use App\Domain\Billing\Support\PreferredPersonnelFeeRuleAudit as RuleAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CancelPreferredPersonnelFeeRule
{
    public function __construct(private readonly Handover $handover) {}

    public function handle(FeeRule $rule, User $actor, string $reason): FeeRule
    {
        $this->handover->authorize($actor);

        return DB::transaction(function () use ($rule, $actor, $reason): FeeRule {
            $locked = $this->handover->lock($rule);
            $approvedSchedule = $locked->status === Status::Scheduled && $locked->version !== null;
            if ($approvedSchedule && $locked->effective_from->toDateString() <= Handover::today()) {
                throw BillingStateException::invalidTransition('preferred-personnel fee rule', Status::Active->value, Status::Cancelled->value);
            }

            $before = RuleAudit::terms($locked);
            $predecessor = $this->handover->predecessor($locked);
            $predecessorBefore = $predecessor === null ? null : RuleAudit::terms($predecessor);
            $this->handover->transition($locked, Status::Cancelled);

            if ($approvedSchedule && $predecessor !== null) {
                $this->handover->restorePredecessor($predecessor, $locked);
            }

            $this->handover->record(AuditEvent::PreferredPersonnelFeeRuleCancelled, $locked, $actor, $reason, $before, $predecessor, $predecessorBefore);

            return $locked;
        });
    }
}
