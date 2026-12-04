<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Audit\Enums\AuditEvent;
use App\Domain\Billing\Enums\PreferredFeeScope;
use App\Domain\Billing\Enums\PreferredPersonnelFeeRuleStatus as Status;
use App\Domain\Billing\Models\PreferredPersonnelFeeRule as FeeRule;
use App\Domain\Billing\Services\PreferredPersonnelFeeRuleHandover as Handover;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreatePreferredPersonnelFeeRule
{
    public function __construct(private readonly Handover $handover) {}

    /**
     * @param  array{calculation_type:string,fixed_amount_minor?:int|null,percentage_basis_points?:int|null,currency?:string|null,calculation_basis:string,scope:string,service_id?:int|null,effective_from:string,effective_to?:string|null,change_reason:string}  $data
     */
    public function handle(array $data, User $actor): FeeRule
    {
        $this->handover->authorize($actor);

        return DB::transaction(function () use ($data, $actor): FeeRule {
            $scope = PreferredFeeScope::from($data['scope']);
            $serviceId = $data['service_id'] ?? null;
            $this->handover->lockScope($scope, $serviceId);

            $rule = new FeeRule([
                'scope' => $scope,
                'service_id' => $serviceId,
                'status' => Status::Draft,
                'created_by' => $actor->id,
            ]);
            $rule->version = 1;
            $rule->fillProposalTerms($data);
            $this->handover->save($rule);
            $this->handover->record(AuditEvent::PreferredPersonnelFeeRuleCreated, $rule, $actor, $data['change_reason']);

            return $rule;
        });
    }
}
