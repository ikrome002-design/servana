<?php

declare(strict_types=1);

namespace App\Http\Requests\Billing;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Approval payload for a percentage platform-fee configuration (Plan §51, §52; Phase 20E; SEC-P00-01
 * B1/B2, owner amendment 1 December 2026). The checker names the exact `expected_version` they
 * reviewed; the action compares it with the row-locked persisted version, so an approval can never
 * apply to terms the checker did not see. A missing or malformed version is a 422 — there is no
 * fallback to "whatever is current". Authorization + MFA + fresh step-up + idempotency are enforced by
 * the route middleware; the request never accepts `status`, `approved_by`, `created_by` or any
 * server-owned field.
 */
final class ApprovePlatformFeeConfigurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'change_reason' => ['required', 'string', 'min:2', 'max:1000'],
            // JSON integer only: a string, float, boolean or null is malformed, never coerced.
            'expected_version' => ['required', 'integer:strict', 'min:1'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('change_reason'))) {
            $this->merge(['change_reason' => trim($this->input('change_reason'))]);
        }
    }
}
