<?php

namespace App\Http\Requests\UnitGroup;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnitGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('unit_groups.create');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('unit_groups', 'name')],
        ];
    }
}
