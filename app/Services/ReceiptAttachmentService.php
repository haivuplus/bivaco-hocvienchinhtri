<?php

namespace App\Services;

use App\Models\ReceiptAttachment;
use App\Models\StockReceipt;
use App\Models\User;
use App\Traits\HasFileUpload;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReceiptAttachmentService
{
    use HasFileUpload;

    /**
     * Store uploaded input voucher files onto private local storage after security & GD sanitization.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, ReceiptAttachment>
     */
    public function storeForReceipt(StockReceipt $receipt, array $files, User $actor): array
    {
        $saved = [];

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $originalName = $file->getClientOriginalName();
            $clientExt = strtolower($file->getClientOriginalExtension());
            $realExt = strtolower($file->extension() ?: $clientExt);

            if (in_array($clientExt, $this->dangerousExtensions, true) || in_array($realExt, $this->dangerousExtensions, true)) {
                throw ValidationException::withMessages([
                    'attachments' => __('File format is blocked for security reasons.'),
                ]);
            }

            $allowedExtensions = config('media.allowed_extensions', ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf']);
            if (! in_array($realExt, $allowedExtensions, true)) {
                throw ValidationException::withMessages([
                    'attachments' => __('Only JPG, PNG, WebP, GIF, or PDF documents are allowed.'),
                ]);
            }

            $rawBase = Str::slug(pathinfo($originalName, PATHINFO_FILENAME));
            $baseName = $rawBase !== '' ? $rawBase : 'voucher';
            $filename = $baseName.'-'.Str::random(10).'.'.$realExt;
            $folder = 'receipts/'.date('Y/m');
            $storedPath = $file->storeAs($folder, $filename, 'local');

            if (! $storedPath) {
                throw new Exception(__('Failed to store uploaded file.'));
            }

            $absolutePath = Storage::disk('local')->path($storedPath);
            $finalRelativePath = $storedPath;

            if (in_array($realExt, config('media.image_extensions', ['jpg', 'jpeg', 'png', 'webp', 'gif']), true)) {
                $finalAbsolutePath = $this->processImage($absolutePath, true);
                if (! $finalAbsolutePath) {
                    Storage::disk('local')->delete($storedPath);

                    throw ValidationException::withMessages([
                        'attachments' => __('Image file is invalid or corrupted.'),
                    ]);
                }

                $localRoot = rtrim(Storage::disk('local')->path(''), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
                $finalRelativePath = ltrim(str_replace($localRoot, '', $finalAbsolutePath), '/\\');
            }

            $saved[] = ReceiptAttachment::query()->create([
                'stock_receipt_id' => $receipt->id,
                'disk' => 'local',
                'file_path' => $finalRelativePath,
                'original_name' => $originalName,
                'mime_type' => Storage::disk('local')->mimeType($finalRelativePath) ?: $file->getClientMimeType(),
                'file_size' => Storage::disk('local')->size($finalRelativePath) ?: $file->getSize(),
                'uploaded_by' => $actor->id,
            ]);
        }

        return $saved;
    }

    public function deleteAttachment(ReceiptAttachment $attachment): void
    {
        if ($attachment->file_path) {
            Storage::disk($attachment->disk ?: 'local')->delete($attachment->file_path);
        }

        $attachment->delete();
    }
}
