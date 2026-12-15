<?php

namespace App\Models;

use App\Enums\ReceiptHistoryAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceiptHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'stock_receipt_id',
        'action',
        'changed_by',
        'reason',
        'before_data',
        'after_data',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'action' => ReceiptHistoryAction::class,
            'before_data' => 'array',
            'after_data' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(StockReceipt::class, 'stock_receipt_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
