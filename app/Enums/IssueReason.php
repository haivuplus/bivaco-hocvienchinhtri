<?php

namespace App\Enums;

enum IssueReason: string
{
    case InternalUse = 'internal_use';
    case TransferToUnit = 'transfer_to_unit';
    case Sale = 'sale';
    case Liquidation = 'liquidation';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::InternalUse => __('Internal usage'),
            self::TransferToUnit => __('Issue to another unit'),
            self::Sale => __('Sale / transfer out'),
            self::Liquidation => __('Liquidation'),
            self::Other => __('Other issue'),
        };
    }
}
