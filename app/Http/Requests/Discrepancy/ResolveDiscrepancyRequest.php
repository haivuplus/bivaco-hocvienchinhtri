<?php

namespace App\Http\Requests\Discrepancy;

use App\Enums\DiscrepancyResolutionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolveDiscrepancyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('discrepancies.resolve');
    }

    public function rules(): array
    {
        return [
            'resolution_type' => ['required', Rule::enum(DiscrepancyResolutionType::class)],
            'related_voucher_code' => ['nullable', 'string', 'max:40'],
            'resolution_note' => ['required', 'string', 'min:3', 'max:2000'],
        ];
    }
}
