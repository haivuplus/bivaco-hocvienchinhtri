<?php

namespace App\Http\Requests\Unit;

use App\Enums\UnitType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('units.edit');
    }

    public function rules(): array
    {
        $unit = $this->route('unit');

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('units', 'code')->ignore($unit?->id)],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in([UnitType::Warehouse->value])],
            'unit_group_id' => ['nullable', 'integer', 'exists:unit_groups,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'manager_name' => ['nullable', 'string', 'max:120'],
            'storekeeper_name' => ['nullable', 'string', 'max:120'],
            'department_head_name' => ['nullable', 'string', 'max:120'],
            'costing_method' => ['required', Rule::in(['fifo', 'weighted_average'])],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
