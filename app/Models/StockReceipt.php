<?php

namespace App\Models;

use App\Enums\ReceiptReason;
use App\Enums\ReceiptSourceType;
use App\Enums\ReceiptStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockReceipt extends Model
{
    protected $fillable = [
        'code',
        'unit_id',
        'receipt_date',
        'reason',
        'source_doc_type',
        'source_doc_no',
        'source_issue_id',
        'deliverer_name',
        'deliverer_address',
        'note',
        'subtotal_amount',
        'vat_amount',
        'total_amount',
        'status',
        'created_by',
        'updated_by',
        'cancelled_by',
        'cancelled_at',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'receipt_date' => 'date',
            'reason' => ReceiptReason::class,
            'source_doc_type' => ReceiptSourceType::class,
            'status' => ReceiptStatus::class,
            'subtotal_amount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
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

    public function sourceIssue(): BelongsTo
    {
        return $this->belongsTo(StockIssue::class, 'source_issue_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockReceiptItem::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ReceiptAttachment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ReceiptHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(ReceiptAdjustment::class, 'original_receipt_id')->orderByDesc('created_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function isCancelled(): bool
    {
        return $this->status === ReceiptStatus::Cancelled;
    }
}
