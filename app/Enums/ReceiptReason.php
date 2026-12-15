<?php

namespace App\Enums;

enum ReceiptReason: string
{
    case SuperiorAllocation = 'superior_allocation';
    case SelfPurchase = 'self_purchase';

    public function label(): string
    {
        return match ($this) {
            self::SuperiorAllocation => __('Superior allocation'),
            self::SelfPurchase => __('Self purchase'),
        };
    }
}
