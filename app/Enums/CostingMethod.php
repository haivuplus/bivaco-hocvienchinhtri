<?php

namespace App\Enums;

enum CostingMethod: string
{
    case Fifo = 'fifo';
    case WeightedAverage = 'weighted_average';
    case SpecificLot = 'specific_lot';

    public function label(): string
    {
        return match ($this) {
            self::Fifo => __('First-In, First-Out (FIFO)'),
            self::WeightedAverage => __('Weighted Average'),
            self::SpecificLot => __('Specific Receipt Lot'),
        };
    }

    /**
     * Methods configurable as a warehouse default costing policy.
     *
     * @return array<self>
     */
    public static function unitDefaults(): array
    {
        return [self::Fifo, self::WeightedAverage];
    }
}
