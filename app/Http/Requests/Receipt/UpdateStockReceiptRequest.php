<?php

namespace App\Http\Requests\Receipt;

use App\Enums\ReceiptReason;
use App\Enums\ReceiptSourceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStockReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('receipts.edit');
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->input('items'))) {
            $this->merge([
                'items' => normalize_numeric_items($this->input('items'), ['qty', 'unit_price', 'vat_rate']),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'receipt_date' => ['required', 'date'],
            'reason' => ['required', Rule::enum(ReceiptReason::class)],
            'source_doc_type' => ['required', Rule::enum(ReceiptSourceType::class)],
            'source_doc_no' => ['nullable', 'string', 'max:100'],
            'source_issue_id' => ['nullable', 'integer', 'exists:stock_issues,id'],
            'deliverer_name' => ['nullable', 'string', 'max:255'],
            'deliverer_address' => ['nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:2000'],
            'edit_reason' => ['required', 'string', 'min:3', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif,pdf', 'max:5120'],
        ];
    }
}
