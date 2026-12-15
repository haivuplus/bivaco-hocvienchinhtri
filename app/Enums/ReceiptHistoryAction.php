<?php

namespace App\Enums;

enum ReceiptHistoryAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Cancelled = 'cancelled';
    case AttachmentAdded = 'attachment_added';
    case AttachmentRemoved = 'attachment_removed';
    case Adjusted = 'adjusted';

    public function label(): string
    {
        return match ($this) {
            self::Created => __('Created receipt'),
            self::Updated => __('Updated unissued receipt'),
            self::Cancelled => __('Cancelled receipt'),
            self::AttachmentAdded => __('Uploaded source document'),
            self::AttachmentRemoved => __('Removed source document'),
            self::Adjusted => __('Applied approved adjustment'),
        };
    }
}
