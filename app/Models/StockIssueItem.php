<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockIssueItem extends Model
{
    protected $fillable = [
        'stock_issue_id',
        'item_id',
        'requested_qty',
        'requested_receipt_item_id',
        'avg_unit_cost',
        'total_amount',
        'cogs_adjustment_amount',
    ];

    protected function casts(): array
    {
        return [
            'requested_qty' => 'decimal:3',
            'avg_unit_cost' => 'decimal:4',
            'total_amount' => 'decimal:2',
            'cogs_adjustment_amount' => 'decimal:2',
        ];
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(StockIssue::class, 'stock_issue_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function requestedReceiptItem(): BelongsTo
    {
        return $this->belongsTo(StockReceiptItem::class, 'requested_receipt_item_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StockIssueAllocation::class);
    }
}
