<?php

namespace App\Http\Requests\UnitGroup;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('unit_groups.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name', '')),
        ]);
    }

    public function rules(): array
    {
        $unitGroup = $this->route('unitGroup');

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('unit_groups', 'name')->ignore($unitGroup?->id)],
        ];
    }
}
