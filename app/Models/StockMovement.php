<?php

namespace App\Models;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'unit_id',
        'item_id',
        'movement_date',
        'movement_type',
        'reference_type',
        'reference_id',
        'reference_code',
        'stock_receipt_item_id',
        'qty_change',
        'unit_cost',
        'value_change',
        'balance_qty_after',
        'balance_value_after',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'movement_date' => 'date',
            'movement_type' => MovementType::class,
            'qty_change' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'value_change' => 'decimal:2',
            'balance_qty_after' => 'decimal:3',
            'balance_value_after' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function receiptItem(): BelongsTo
    {
        return $this->belongsTo(StockReceiptItem::class, 'stock_receipt_item_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
