<?php

namespace App\Enums;

enum ReceiptSourceType: string
{
    case Invoice = 'invoice';
    case InternalIssue = 'internal_issue';

    public function label(): string
    {
        return match ($this) {
            self::Invoice => __('Invoice'),
            self::InternalIssue => __('Issuing unit stock issue voucher'),
        };
    }
}
