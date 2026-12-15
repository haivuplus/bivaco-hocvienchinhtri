<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceiptAdjustmentIssueImpact extends Model
{
    protected $fillable = [
        'receipt_adjustment_id',
        'receipt_adjustment_item_id',
        'stock_issue_id',
        'stock_issue_allocation_id',
        'affected_qty',
        'old_unit_cost',
        'new_unit_cost',
        'cogs_delta',
    ];

    protected function casts(): array
    {
        return [
            'affected_qty' => 'decimal:3',
            'old_unit_cost' => 'decimal:4',
            'new_unit_cost' => 'decimal:4',
            'cogs_delta' => 'decimal:2',
        ];
    }

    public function adjustment(): BelongsTo
    {
        return $this->belongsTo(ReceiptAdjustment::class, 'receipt_adjustment_id');
    }

    public function adjustmentItem(): BelongsTo
    {
        return $this->belongsTo(ReceiptAdjustmentItem::class, 'receipt_adjustment_item_id');
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(StockIssue::class, 'stock_issue_id');
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(StockIssueAllocation::class, 'stock_issue_allocation_id');
    }
}
