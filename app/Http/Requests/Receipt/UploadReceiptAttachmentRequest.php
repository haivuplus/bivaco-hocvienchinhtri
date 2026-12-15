<?php

namespace App\Http\Requests\Receipt;

use Illuminate\Foundation\Http\FormRequest;

class UploadReceiptAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return has_permission('receipts.upload_attachment');
    }

    public function rules(): array
    {
        return [
            'attachments' => ['required', 'array', 'min:1', 'max:10'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,webp,gif,pdf', 'max:5120'],
        ];
    }
}
