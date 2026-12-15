<?php

namespace App\Http\Requests\Adjustment;

use Illuminate\Foundation\Http\FormRequest;

class ReviewAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('adjustments.approve');
    }

    public function rules(): array
    {
        $isReject = $this->routeIs('adjustments.reject');

        return [
            'approval_note' => [$isReject ? 'required' : 'nullable', 'string', 'min:3', 'max:1000'],
        ];
    }
}
