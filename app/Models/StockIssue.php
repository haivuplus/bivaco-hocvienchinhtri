<?php

namespace App\Models;

use App\Enums\CostingMethod;
use App\Enums\IssueReason;
use App\Enums\IssueStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockIssue extends Model
{
    protected $fillable = [
        'code',
        'unit_id',
        'issue_date',
        'reason',
        'destination_unit_id',
        'source_doc_no',
        'receiver_name',
        'receiver_address',
        'costing_method',
        'note',
        'total_cogs_amount',
        'cogs_adjustment_amount',
        'status',
        'created_by',
        'cancelled_by',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'reason' => IssueReason::class,
            'costing_method' => CostingMethod::class,
            'status' => IssueStatus::class,
            'total_cogs_amount' => 'decimal:2',
            'cogs_adjustment_amount' => 'decimal:2',
            'cancelled_at' => 'datetime',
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

    public function destinationUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'destination_unit_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockIssueItem::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StockIssueAllocation::class);
    }

    public function linkedReceipts(): HasMany
    {
        return $this->hasMany(StockReceipt::class, 'source_issue_id');
    }

    public function adjustmentImpacts(): HasMany
    {
        return $this->hasMany(ReceiptAdjustmentIssueImpact::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function isCancelled(): bool
    {
        return $this->status === IssueStatus::Cancelled;
    }
}
