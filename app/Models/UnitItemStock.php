<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitItemStock extends Model
{
    protected $fillable = [
        'unit_id',
        'item_id',
        'on_hand_qty',
        'total_value',
        'avg_unit_cost',
        'last_movement_at',
    ];

    protected function casts(): array
    {
        return [
            'on_hand_qty' => 'decimal:3',
            'total_value' => 'decimal:2',
            'avg_unit_cost' => 'decimal:4',
            'last_movement_at' => 'datetime',
        ];
    }

    #[Scope]
    protected function forUserUnit(Builder $query, ?User $user): Builder
    {
        if ($user && $user->unit_id !== null) {
            return $query->where('unit_id', $user->unit_id);
        }

        return $query;
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
