<?php

namespace App\Http\Requests\ItemCategory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('item_categories.edit');
    }

    public function rules(): array
    {
        $category = $this->route('itemCategory');

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('item_categories', 'name')->ignore($category?->id)],
        ];
    }
}
