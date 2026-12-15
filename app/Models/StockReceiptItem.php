<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockReceiptItem extends Model
{
    protected $fillable = [
        'stock_receipt_id',
        'item_id',
        'original_qty',
        'effective_qty',
        'issued_qty',
        'remaining_qty',
        'unit_price',
        'effective_unit_price',
        'vat_rate',
        'subtotal_amount',
        'vat_amount',
        'total_amount',
    ];

    protected function casts(): array
    {
        return [
            'original_qty' => 'decimal:3',
            'effective_qty' => 'decimal:3',
            'issued_qty' => 'decimal:3',
            'remaining_qty' => 'decimal:3',
            'unit_price' => 'decimal:4',
            'effective_unit_price' => 'decimal:4',
            'vat_rate' => 'decimal:2',
            'subtotal_amount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(StockReceipt::class, 'stock_receipt_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StockIssueAllocation::class, 'stock_receipt_item_id');
    }
}
