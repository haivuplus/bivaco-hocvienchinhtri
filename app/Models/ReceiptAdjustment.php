<?php

namespace App\Models;

use App\Enums\AdjustmentStatus;
use App\Enums\AdjustmentType;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReceiptAdjustment extends Model
{
    protected $fillable = [
        'code',
        'original_receipt_id',
        'unit_id',
        'adjustment_type',
        'reason',
        'status',
        'has_discrepancy',
        'total_inventory_value_delta',
        'total_cogs_delta',
        'affected_issue_count',
        'created_by',
        'approved_by',
        'approved_at',
        'approval_note',
    ];

    protected function casts(): array
    {
        return [
            'adjustment_type' => AdjustmentType::class,
            'status' => AdjustmentStatus::class,
            'has_discrepancy' => 'boolean',
            'total_inventory_value_delta' => 'decimal:2',
            'total_cogs_delta' => 'decimal:2',
            'affected_issue_count' => 'integer',
            'approved_at' => 'datetime',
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

    public function originalReceipt(): BelongsTo
    {
        return $this->belongsTo(StockReceipt::class, 'original_receipt_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReceiptAdjustmentItem::class);
    }

    public function issueImpacts(): HasMany
    {
        return $this->hasMany(ReceiptAdjustmentIssueImpact::class);
    }

    public function discrepancies(): HasMany
    {
        return $this->hasMany(InventoryDiscrepancy::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
