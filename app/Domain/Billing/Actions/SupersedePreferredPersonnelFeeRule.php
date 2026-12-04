<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Billing\Enums\PreferredPersonnelFeeRuleStatus as Status;
use App\Domain\Billing\Exceptions\BillingStateException;
use App\Domain\Billing\Exceptions\PreferredPersonnelFeeReviewException;
use App\Domain\Billing\Models\PreferredPersonnelFeeRule as FeeRule;
use App\Domain\Billing\Services\PreferredPersonnelFeeRuleHandover as Handover;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Propose an independent review of a replacement for the currently effective rule. */
final class SupersedePreferredPersonnelFeeRule
{
    public function __construct(private readonly Handover $handover) {}

    /** @param  array{calculation_type:string,fixed_amount_minor?:int|null,percentage_basis_points?:int|null,currency?:string|null,calculation_basis:string,effective_from:string,effective_to?:string|null,change_reason:string}  $data */
    public function handle(FeeRule $current, array $data, User $actor): FeeRule
    {
        $this->handover->authorize($actor);

        return DB::transaction(function () use ($current, $data, $actor): FeeRule {
            $locked = $this->handover->lock($current);
            $today = Handover::today();
            $this->handover->bookkeep($locked->scope, $locked->service_id, $today);
            $locked->refresh();

            if ($locked->status !== Status::Active) {
                throw BillingStateException::invalidTransition('preferred-personnel fee rule', $locked->status->value, Status::Superseded->value);
            }

            if (! $this->handover->canPropose($locked, $today)) {
                throw PreferredPersonnelFeeReviewException::predecessorChanged();
            }

            $successor = new FeeRule([
                'scope' => $locked->scope,
                'service_id' => $locked->service_id,
                'status' => Status::Draft,
                'created_by' => $actor->id,
            ]);
            $successor->version = 1;
            $successor->predecessor_id = $locked->id;
            $successor->predecessor_revision = $locked->window_revision ?? 0;
            $successor->fillProposalTerms($data);
            $this->handover->save($successor);
            $this->handover->record(AuditEvent::PreferredPersonnelFeeRuleProposed, $successor, $actor, $data['change_reason'], predecessor: $locked);

            return $successor;
        });
    }
}
