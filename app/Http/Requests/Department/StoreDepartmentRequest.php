<?php

namespace App\Http\Requests\Department;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('departments.create');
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
        return [
            'code' => ['nullable', 'string', 'max:30', Rule::unique('departments', 'code')],
            'name' => ['required', 'string', 'max:150', Rule::unique('departments', 'name')],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
