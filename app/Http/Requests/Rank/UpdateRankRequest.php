<?php

namespace App\Http\Requests\Rank;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('ranks.edit');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name', '')),
        ]);
    }

    public function rules(): array
    {
        $rank = $this->route('rank');

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('ranks', 'name')->ignore($rank?->id)],
        ];
    }
}
