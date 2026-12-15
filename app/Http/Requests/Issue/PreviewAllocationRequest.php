<?php

namespace App\Http\Requests\Issue;

use App\Enums\CostingMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PreviewAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission(['issues.create', 'issues.view']);
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->input('items'))) {
            $this->merge([
                'items' => normalize_numeric_items($this->input('items'), ['qty']),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'costing_method' => ['nullable', Rule::enum(CostingMethod::class)],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'distinct', 'exists:items,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.requested_receipt_item_id' => ['nullable', 'integer', 'exists:stock_receipt_items,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.*.item_id.distinct' => __('Duplicate items are not allowed in the same issue voucher.'),
        ];
    }
}
