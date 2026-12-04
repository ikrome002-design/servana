<?php

declare(strict_types=1);

namespace App\Http\Requests\Billing;

/** The exact persisted preferred-personnel fee proposal reviewed by the checker. */
final class ReviewPreferredPersonnelFeeRuleRequest extends ChangeReasonRequest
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
