<?php

namespace App\Http\Requests\Role;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRoleMatrixRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('roles.edit');
    }

    public function rules(): array
    {
        return [
            'matrix' => ['nullable', 'array'],
            'matrix.*' => ['nullable', 'array'],
            'matrix.*.*' => ['integer', 'exists:permissions,id'],
        ];
    }
}
