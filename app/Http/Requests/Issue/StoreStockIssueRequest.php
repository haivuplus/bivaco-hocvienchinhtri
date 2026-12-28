<?php

namespace App\Http\Requests\Issue;

use App\Enums\CostingMethod;
use App\Enums\IssueReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('issues.create');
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
            'issue_date' => ['required', 'date'],
            'reason' => ['required', Rule::enum(IssueReason::class)],
            'destination_unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'source_doc_no' => ['nullable', 'string', 'max:100'],
            'receiver_name' => ['nullable', 'string', 'max:255'],
            'receiver_address' => ['nullable', 'string', 'max:500'],
            'costing_method' => ['nullable', Rule::enum(CostingMethod::class)],
            'note' => ['nullable', 'string', 'max:2000'],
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
