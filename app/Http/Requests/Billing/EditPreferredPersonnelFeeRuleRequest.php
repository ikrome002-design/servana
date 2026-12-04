<?php

declare(strict_types=1);

namespace App\Http\Requests\Billing;

/** Updated draft terms, bound to the version the maker last opened. */
final class EditPreferredPersonnelFeeRuleRequest extends SupersedePreferredPersonnelFeeRuleRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'expected_version' => ['required', 'integer:strict', 'min:1'],
        ];
    }
}
