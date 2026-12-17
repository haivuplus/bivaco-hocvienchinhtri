<?php

namespace App\Http\Requests\Role;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('roles.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'label' => trim((string) $this->input('label', '')),
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
        ]);
    }

    public function rules(): array
    {
        $role = $this->route('role');

        return [
            'label' => ['required', 'string', 'max:120', Rule::unique('roles', 'label')->ignore($role?->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
