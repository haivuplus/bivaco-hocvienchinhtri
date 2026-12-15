<?php

namespace App\Models;

use App\Enums\DiscrepancyResolutionType;
use App\Enums\DiscrepancyStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryDiscrepancy extends Model
{
    protected $fillable = [
        'code',
        'receipt_adjustment_id',
        'receipt_adjustment_item_id',
        'original_receipt_id',
        'stock_receipt_item_id',
        'unit_id',
        'item_id',
        'shortage_qty',
        'unit_cost',
        'shortage_value',
        'status',
        'resolution_type',
        'resolution_note',
        'related_voucher_code',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'shortage_qty' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'shortage_value' => 'decimal:2',
            'status' => DiscrepancyStatus::class,
            'resolution_type' => DiscrepancyResolutionType::class,
            'resolved_at' => 'datetime',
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

    public function adjustment(): BelongsTo
    {
        return $this->belongsTo(ReceiptAdjustment::class, 'receipt_adjustment_id');
    }

    public function adjustmentItem(): BelongsTo
    {
        return $this->belongsTo(ReceiptAdjustmentItem::class, 'receipt_adjustment_item_id');
    }

    public function originalReceipt(): BelongsTo
    {
        return $this->belongsTo(StockReceipt::class, 'original_receipt_id');
    }

    public function receiptItem(): BelongsTo
    {
        return $this->belongsTo(StockReceiptItem::class, 'stock_receipt_item_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
