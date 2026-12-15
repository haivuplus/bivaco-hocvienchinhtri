<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockIssueAllocation extends Model
{
    protected $fillable = [
        'stock_issue_id',
        'stock_issue_item_id',
        'stock_receipt_item_id',
        'item_id',
        'qty',
        'unit_price',
        'amount',
        'cogs_adjustment_amount',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'unit_price' => 'decimal:4',
            'amount' => 'decimal:2',
            'cogs_adjustment_amount' => 'decimal:2',
        ];
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(StockIssue::class, 'stock_issue_id');
    }

    public function issueItem(): BelongsTo
    {
        return $this->belongsTo(StockIssueItem::class, 'stock_issue_item_id');
    }

    public function receiptItem(): BelongsTo
    {
        return $this->belongsTo(StockReceiptItem::class, 'stock_receipt_item_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
