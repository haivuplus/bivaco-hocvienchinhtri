<?php

namespace App\Enums;

enum UnitType: string
{
    case Department = 'department';
    case Branch = 'branch';
    case Warehouse = 'warehouse';
    case Workshop = 'workshop';
    case Project = 'project';

    public function label(): string
    {
        return match ($this) {
            self::Department => __('Department'),
            self::Branch => __('Branch'),
            self::Warehouse => __('Warehouse'),
            self::Workshop => __('Workshop'),
            self::Project => __('Project Board'),
        };
    }

    /**
     * Unit types selectable when creating or editing units in the UI.
     *
     * @return array<self>
     */
    public static function selectable(): array
    {
        return [self::Warehouse];
    }
}
