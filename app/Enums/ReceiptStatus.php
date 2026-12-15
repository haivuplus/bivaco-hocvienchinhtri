<?php

namespace App\Enums;

enum ReceiptStatus: string
{
    case Active = 'active';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => __('Posted'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'ok',
            self::Cancelled => 'bad',
        };
    }
}
