<?php

namespace App\Http\Requests\Item;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('items.edit');
    }

    public function rules(): array
    {
        $item = $this->route('item');

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('items', 'code')->ignore($item?->id)],
            'name' => ['required', 'string', 'max:180'],
            'item_category_id' => ['required', 'integer', 'exists:item_categories,id'],
            'unit_of_measure' => ['required', 'string', 'max:50'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
