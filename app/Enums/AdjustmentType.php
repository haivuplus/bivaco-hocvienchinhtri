<?php

namespace App\Enums;

enum AdjustmentType: string
{
    case Quantity = 'quantity';
    case UnitPrice = 'unit_price';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Quantity => __('Quantity adjustment'),
            self::UnitPrice => __('Unit price adjustment'),
            self::Both => __('Quantity & unit price adjustment'),
        };
    }
}
