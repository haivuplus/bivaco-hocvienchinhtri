<?php

namespace App\Http\Requests\Department;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('departments.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => trim((string) $this->input('code', '')),
            'name' => trim((string) $this->input('name', '')),
        ]);
    }

    public function rules(): array
    {
        $department = $this->route('department');

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('departments', 'code')->ignore($department?->id)],
            'name' => ['required', 'string', 'max:150', Rule::unique('departments', 'name')->ignore($department?->id)],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
