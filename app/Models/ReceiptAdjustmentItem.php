<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReceiptAdjustmentItem extends Model
{
    protected $fillable = [
        'receipt_adjustment_id',
        'stock_receipt_item_id',
        'item_id',
        'old_qty',
        'new_qty',
        'qty_delta',
        'issued_qty_snapshot',
        'lot_remaining_snapshot',
        'applied_stock_qty_delta',
        'shortage_discrepancy_qty',
        'old_unit_price',
        'new_unit_price',
        'price_delta',
        'inventory_value_delta',
        'cogs_value_delta',
    ];

    protected function casts(): array
    {
        return [
            'old_qty' => 'decimal:3',
            'new_qty' => 'decimal:3',
            'qty_delta' => 'decimal:3',
            'issued_qty_snapshot' => 'decimal:3',
            'lot_remaining_snapshot' => 'decimal:3',
            'applied_stock_qty_delta' => 'decimal:3',
            'shortage_discrepancy_qty' => 'decimal:3',
            'old_unit_price' => 'decimal:4',
            'new_unit_price' => 'decimal:4',
            'price_delta' => 'decimal:4',
            'inventory_value_delta' => 'decimal:2',
            'cogs_value_delta' => 'decimal:2',
        ];
    }

    public function adjustment(): BelongsTo
    {
        return $this->belongsTo(ReceiptAdjustment::class, 'receipt_adjustment_id');
    }

    public function receiptItem(): BelongsTo
    {
        return $this->belongsTo(StockReceiptItem::class, 'stock_receipt_item_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function issueImpacts(): HasMany
    {
        return $this->hasMany(ReceiptAdjustmentIssueImpact::class);
    }
}
