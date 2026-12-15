<?php

namespace App\Http\Requests\Receipt;

use Illuminate\Foundation\Http\FormRequest;

class CancelStockReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('receipts.cancel');
    }

    public function rules(): array
    {
        return [
            'cancel_reason' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }
}
