<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Billing\Enums\PreferredPersonnelFeeRuleStatus as Status;
use App\Domain\Billing\Exceptions\BillingStateException;
use App\Domain\Billing\Exceptions\PreferredPersonnelFeeReviewException as ReviewException;
use App\Domain\Billing\Models\PreferredPersonnelFeeRule as FeeRule;
use App\Domain\Billing\Services\PreferredPersonnelFeeRuleHandover as Handover;
use App\Domain\Billing\Support\PreferredPersonnelFeeRuleAudit as RuleAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class EditPreferredPersonnelFeeRuleDraft
{
    public function __construct(private readonly Handover $handover) {}

    /** @param  array{calculation_type:string,fixed_amount_minor?:int|null,percentage_basis_points?:int|null,currency?:string|null,calculation_basis:string,effective_from:string,effective_to?:string|null,change_reason:string}  $data */
    public function handle(FeeRule $rule, array $data, User $actor, int $expectedVersion): FeeRule
    {
        $this->handover->authorize($actor);

        return DB::transaction(function () use ($rule, $data, $actor, $expectedVersion): FeeRule {
            $locked = $this->handover->lock($rule);

            if ($locked->status !== Status::Draft) {
                throw BillingStateException::activeTermsImmutable();
            }

            if ($locked->version === null || $locked->created_by === null) {
                throw ReviewException::unverifiedDraft();
            }

            if ($locked->created_by !== $actor->id) {
                throw ReviewException::notCreator();
            }

            if ($locked->version !== $expectedVersion) {
                throw ReviewException::staleVersion();
            }

            $predecessor = $this->handover->predecessor($locked);
            if ($predecessor !== null && (($predecessor->window_revision ?? 0) !== $locked->predecessor_revision
                || ! $this->handover->canPropose($predecessor, Handover::today()))) {
                throw ReviewException::predecessorChanged();
            }

            $before = RuleAudit::terms($locked);
            $locked->fillProposalTerms($data);
            $locked->version++;
            $this->handover->save($locked);
            $this->handover->record(AuditEvent::PreferredPersonnelFeeRuleEdited, $locked, $actor, $data['change_reason'], $before, $predecessor);

            return $locked;
        });
    }
}
