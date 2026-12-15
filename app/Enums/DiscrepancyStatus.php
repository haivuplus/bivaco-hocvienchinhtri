<?php

namespace App\Enums;

enum DiscrepancyStatus: string
{
    case Pending = 'pending';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending resolution'),
            self::Resolved => __('Resolved'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bad',
            self::Resolved => 'ok',
        };
    }
}
