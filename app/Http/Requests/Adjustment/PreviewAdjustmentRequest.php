<?php

namespace App\Http\Requests\Adjustment;

use Illuminate\Foundation\Http\FormRequest;

class PreviewAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('adjustments.create');
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->input('items'))) {
            $this->merge([
                'items' => normalize_numeric_items($this->input('items'), ['new_qty', 'new_unit_price']),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.stock_receipt_item_id' => ['required', 'integer', 'exists:stock_receipt_items,id'],
            'items.*.new_qty' => ['required', 'numeric', 'min:0'],
            'items.*.new_unit_price' => ['required', 'numeric', 'min:0'],
        ];
    }
}
