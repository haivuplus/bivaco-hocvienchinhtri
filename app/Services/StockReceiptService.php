<?php

namespace App\Services;

use App\Enums\CostingMethod;
use App\Enums\IssueStatus;
use App\Enums\MovementType;
use App\Enums\ReceiptHistoryAction;
use App\Enums\ReceiptSourceType;
use App\Enums\ReceiptStatus;
use App\Models\ReceiptAttachment;
use App\Models\ReceiptHistory;
use App\Models\StockIssue;
use App\Models\StockIssueAllocation;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use App\Models\StockReceiptItem;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockReceiptService
{
    public function __construct(
        private WarehouseCodeGenerator $codeGenerator,
        private StockLedgerService $ledgerService,
        private ReceiptAttachmentService $attachmentService,
    ) {}

    public function paginate(array $filters, ?User $user): LengthAwarePaginator
    {
        return StockReceipt::query()
            ->forUserUnit($user)
            ->with([
                'unit:id,code,name,costing_method',
                'creator:id,name',
                'items.item:id,code,name,unit_of_measure',
                'attachments:id,stock_receipt_id,original_name,mime_type',
            ])
            ->withCount(['adjustments', 'attachments'])
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('source_doc_no', 'like', "%{$search}%")
                        ->orWhereHas('items.item', fn ($iq) => $iq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
                });
            })
            ->when($filters['unit_id'] ?? null, fn ($query, $unitId) => $query->where('unit_id', $unitId))
            ->when($filters['item_id'] ?? null, fn ($query, $itemId) => $query->whereHas('items', fn ($iq) => $iq->where('item_id', $itemId)))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['from_date'] ?? null, fn ($query, string $from) => $query->whereDate('receipt_date', '>=', $from))
            ->when($filters['to_date'] ?? null, fn ($query, string $to) => $query->whereDate('receipt_date', '<=', $to))
            ->orderByDesc('receipt_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * Batch-resolve which receipts on a paginated page are locked for direct edit (prevents N+1 queries).
     *
     * @param  Collection<int, StockReceipt>  $receipts
     * @return array<int, bool>
     */
    public function getLockedReceiptIds(Collection $receipts): array
    {
        if ($receipts->isEmpty()) {
            return [];
        }

        $locked = [];
        $allItemIds = [];
        $waReceipts = [];

        foreach ($receipts as $receipt) {
            if ($receipt->isCancelled() || (int) ($receipt->adjustments_count ?? 0) > 0) {
                $locked[$receipt->id] = true;

                continue;
            }

            foreach ($receipt->items as $line) {
                if (
                    (float) $line->issued_qty > 0
                    || abs((float) $line->effective_qty - (float) $line->original_qty) > 0.0005
                    || abs((float) $line->effective_unit_price - (float) $line->unit_price) > 0.0005
                ) {
                    $locked[$receipt->id] = true;
                    break;
                }
                $allItemIds[$line->id] = $receipt->id;
            }

            if (! isset($locked[$receipt->id]) && $receipt->unit?->costing_method === CostingMethod::WeightedAverage) {
                $waReceipts[] = $receipt;
            }
        }

        if (! empty($allItemIds)) {
            $allocatedItemIds = StockIssueAllocation::query()
                ->whereIn('stock_receipt_item_id', array_keys($allItemIds))
                ->whereHas('issue', fn ($q) => $q->where('status', IssueStatus::Active->value))
                ->pluck('stock_receipt_item_id')
                ->all();

            foreach ($allocatedItemIds as $rItemId) {
                if (isset($allItemIds[$rItemId])) {
                    $locked[$allItemIds[$rItemId]] = true;
                }
            }
        }

        foreach ($waReceipts as $waReceipt) {
            if (! isset($locked[$waReceipt->id]) && $this->isLockedForDirectEdit($waReceipt)) {
                $locked[$waReceipt->id] = true;
            }
        }

        return $locked;
    }

    /**
     * Determine whether a receipt has already been consumed by downstream stock issues
     * or already entered an adjustment lifecycle, locking direct edits/cancellations.
     */
    public function isLockedForDirectEdit(StockReceipt $receipt): bool
    {
        if ($receipt->isCancelled()) {
            return true;
        }

        // Query fresh without mutating caller's eager-loaded unit/items relations
        $unit = Unit::query()->select(['id', 'costing_method'])->find($receipt->unit_id);
        $items = $receipt->items()->get(['id', 'item_id', 'original_qty', 'effective_qty', 'issued_qty', 'unit_price', 'effective_unit_price']);

        foreach ($items as $line) {
            if (
                (float) $line->issued_qty > 0
                || abs((float) $line->effective_qty - (float) $line->original_qty) > 0.0005
                || abs((float) $line->effective_unit_price - (float) $line->unit_price) > 0.0005
            ) {
                return true;
            }
        }

        $lineIds = $items->pluck('id')->all();
        if (! empty($lineIds)) {
            $hasAllocations = StockIssueAllocation::query()
                ->whereIn('stock_receipt_item_id', $lineIds)
                ->whereHas('issue', fn ($q) => $q->where('status', IssueStatus::Active->value))
                ->exists();

            if ($hasAllocations) {
                return true;
            }
        }

        if ($receipt->adjustments()->exists()) {
            return true;
        }

        if ($unit && $unit->costing_method === CostingMethod::WeightedAverage) {
            $firstReceiptMovementId = StockMovement::query()
                ->where('reference_type', StockReceipt::class)
                ->where('reference_id', $receipt->id)
                ->min('id');

            $itemIds = $items->pluck('item_id')->unique()->all();

            if (! empty($itemIds)) {
                $receiptDate = $receipt->receipt_date->toDateString();

                $hasDownstreamWaIssue = StockMovement::query()
                    ->where('unit_id', $receipt->unit_id)
                    ->whereIn('item_id', $itemIds)
                    ->where('movement_type', MovementType::Issue->value)
                    ->whereExists(function ($q) {
                        $q->selectRaw('1')
                            ->from('stock_issues')
                            ->whereColumn('stock_issues.id', 'stock_movements.reference_id')
                            ->where('stock_issues.status', IssueStatus::Active->value);
                    })
                    ->where(function ($q) use ($receiptDate, $firstReceiptMovementId) {
                        $q->whereDate('movement_date', '>', $receiptDate);
                        if ($firstReceiptMovementId) {
                            $q->orWhere(function ($sameDay) use ($receiptDate, $firstReceiptMovementId) {
                                $sameDay->whereDate('movement_date', '=', $receiptDate)
                                    ->where('id', '>', $firstReceiptMovementId);
                            });
                        }
                    })
                    ->exists();

                if ($hasDownstreamWaIssue) {
                    return true;
                }
            }
        }

        return false;
    }

    public function create(array $data, array $files, User $actor): StockReceipt
    {
        $unitId = (int) $data['unit_id'];

        if (! $actor->canAccessUnit($unitId)) {
            throw ValidationException::withMessages([
                'unit_id' => __('You do not have permission to create receipts for this unit.'),
            ]);
        }

        $sourceIssueId = $data['source_issue_id'] ?? null;
        if (($data['source_doc_type'] ?? null) === ReceiptSourceType::InternalIssue->value && $sourceIssueId) {
            $sourceIssue = StockIssue::query()->find($sourceIssueId);
            if (! $sourceIssue || $sourceIssue->isCancelled()) {
                throw ValidationException::withMessages([
                    'source_issue_id' => __('Referenced issue voucher is invalid or cancelled.'),
                ]);
            }
        } else {
            $sourceIssueId = null;
        }

        return DB::transaction(function () use ($data, $files, $actor, $unitId, $sourceIssueId) {
            $unit = Unit::query()->lockForUpdate()->findOrFail($unitId);
            $code = $this->codeGenerator->next('stock_receipts', 'PN');

            $receipt = StockReceipt::query()->create([
                'code' => $code,
                'unit_id' => $unit->id,
                'receipt_date' => $data['receipt_date'],
                'reason' => $data['reason'],
                'source_doc_type' => $data['source_doc_type'],
                'source_doc_no' => $data['source_doc_no'] ?? null,
                'source_issue_id' => $sourceIssueId,
                'deliverer_name' => $data['deliverer_name'] ?? null,
                'deliverer_address' => $data['deliverer_address'] ?? null,
                'note' => $data['note'] ?? null,
                'subtotal_amount' => 0,
                'vat_amount' => 0,
                'total_amount' => 0,
                'status' => ReceiptStatus::Active,
                'created_by' => $actor->id,
            ]);

            [$subtotal, $vat, $total] = $this->applyReceiptLines($receipt, $unit, $data['items'], $actor);

            $receipt->update([
                'subtotal_amount' => $subtotal,
                'vat_amount' => $vat,
                'total_amount' => $total,
            ]);

            if (! empty($files)) {
                $this->attachmentService->storeForReceipt($receipt, $files, $actor);
            }

            $this->recordHistory($receipt, ReceiptHistoryAction::Created, $actor, null, null, $this->snapshotReceipt($receipt));

            return $receipt->fresh(['unit', 'items.item', 'attachments', 'histories.actor']);
        });
    }

    public function update(StockReceipt $receipt, array $data, array $files, User $actor): StockReceipt
    {
        if (! $actor->canAccessUnit($receipt->unit_id)) {
            throw ValidationException::withMessages([
                'unit_id' => __('You do not have permission to modify receipts for this unit.'),
            ]);
        }

        $targetUnitId = (int) $data['unit_id'];
        if (! $actor->canAccessUnit($targetUnitId)) {
            throw ValidationException::withMessages([
                'unit_id' => __('You do not have permission to assign receipts to this unit.'),
            ]);
        }

        return DB::transaction(function () use ($receipt, $data, $files, $actor, $targetUnitId) {
            $lockedReceipt = StockReceipt::query()->lockForUpdate()->findOrFail($receipt->id);

            if ($this->isLockedForDirectEdit($lockedReceipt)) {
                throw ValidationException::withMessages([
                    'receipt' => __('This receipt has already incurred stock issues and cannot be edited directly. Please create a receipt adjustment instead.'),
                ]);
            }

            $beforeSnapshot = $this->snapshotReceipt($lockedReceipt);
            $oldUnit = Unit::query()->lockForUpdate()->findOrFail($lockedReceipt->unit_id);
            $oldItems = $lockedReceipt->items()->orderBy('item_id')->lockForUpdate()->get();

            foreach ($oldItems as $oldItem) {
                $stock = $this->ledgerService->lockOrCreateStock($oldUnit->id, $oldItem->item_id);
                $qty = (float) $oldItem->remaining_qty;
                $value = round($qty * (float) $oldItem->effective_unit_price, 2);

                $stockAfter = $this->ledgerService->applyStockDelta($stock, -$qty, -$value, true);
                $stockAfter = $this->ledgerService->syncFromActiveLots($stockAfter, $oldUnit);

                $this->ledgerService->recordMovement(
                    $oldUnit->id,
                    $oldItem->item_id,
                    $lockedReceipt->receipt_date->toDateString(),
                    MovementType::ReceiptCancel,
                    StockReceipt::class,
                    $lockedReceipt->id,
                    $lockedReceipt->code,
                    $oldItem->id,
                    -$qty,
                    (float) $oldItem->effective_unit_price,
                    -$value,
                    $stockAfter,
                    $actor->id
                );
            }

            $lockedReceipt->items()->delete();

            $newUnit = $targetUnitId === $oldUnit->id ? $oldUnit : Unit::query()->lockForUpdate()->findOrFail($targetUnitId);
            $sourceIssueId = ($data['source_doc_type'] ?? null) === ReceiptSourceType::InternalIssue->value
                ? ($data['source_issue_id'] ?? null)
                : null;

            $lockedReceipt->update([
                'unit_id' => $newUnit->id,
                'receipt_date' => $data['receipt_date'],
                'reason' => $data['reason'],
                'source_doc_type' => $data['source_doc_type'],
                'source_doc_no' => $data['source_doc_no'] ?? null,
                'source_issue_id' => $sourceIssueId,
                'deliverer_name' => $data['deliverer_name'] ?? null,
                'deliverer_address' => $data['deliverer_address'] ?? null,
                'note' => $data['note'] ?? null,
                'updated_by' => $actor->id,
            ]);

            [$subtotal, $vat, $total] = $this->applyReceiptLines($lockedReceipt, $newUnit, $data['items'], $actor);

            $lockedReceipt->update([
                'subtotal_amount' => $subtotal,
                'vat_amount' => $vat,
                'total_amount' => $total,
            ]);

            if (! empty($files)) {
                $this->attachmentService->storeForReceipt($lockedReceipt, $files, $actor);
            }

            $this->recordHistory(
                $lockedReceipt,
                ReceiptHistoryAction::Updated,
                $actor,
                $data['edit_reason'] ?? null,
                $beforeSnapshot,
                $this->snapshotReceipt($lockedReceipt)
            );

            return $lockedReceipt->fresh(['unit', 'items.item', 'attachments', 'histories.actor']);
        });
    }

    public function cancel(StockReceipt $receipt, string $reason, User $actor): StockReceipt
    {
        if (! $actor->canAccessUnit($receipt->unit_id)) {
            throw ValidationException::withMessages([
                'receipt' => __('You do not have permission to cancel receipts for this unit.'),
            ]);
        }

        return DB::transaction(function () use ($receipt, $reason, $actor) {
            $lockedReceipt = StockReceipt::query()->lockForUpdate()->findOrFail($receipt->id);

            if ($this->isLockedForDirectEdit($lockedReceipt)) {
                throw ValidationException::withMessages([
                    'receipt' => __('This receipt has already incurred stock issues or is already cancelled and cannot be cancelled directly.'),
                ]);
            }

            $beforeSnapshot = $this->snapshotReceipt($lockedReceipt);
            $unit = Unit::query()->lockForUpdate()->findOrFail($lockedReceipt->unit_id);
            $items = $lockedReceipt->items()->orderBy('item_id')->lockForUpdate()->get();

            foreach ($items as $line) {
                $stock = $this->ledgerService->lockOrCreateStock($unit->id, $line->item_id);
                $qty = (float) $line->remaining_qty;
                $value = round($qty * (float) $line->effective_unit_price, 2);

                $line->update(['remaining_qty' => 0]);

                $stockAfter = $this->ledgerService->applyStockDelta($stock, -$qty, -$value, true);
                $stockAfter = $this->ledgerService->syncFromActiveLots($stockAfter, $unit);

                $this->ledgerService->recordMovement(
                    $unit->id,
                    $line->item_id,
                    $lockedReceipt->receipt_date->toDateString(),
                    MovementType::ReceiptCancel,
                    StockReceipt::class,
                    $lockedReceipt->id,
                    $lockedReceipt->code,
                    $line->id,
                    -$qty,
                    (float) $line->effective_unit_price,
                    -$value,
                    $stockAfter,
                    $actor->id
                );
            }

            $lockedReceipt->update([
                'status' => ReceiptStatus::Cancelled,
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            $this->recordHistory($lockedReceipt, ReceiptHistoryAction::Cancelled, $actor, $reason, $beforeSnapshot, $this->snapshotReceipt($lockedReceipt));

            return $lockedReceipt->fresh(['unit', 'items.item', 'histories.actor']);
        });
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function addAttachments(StockReceipt $receipt, array $files, User $actor): array
    {
        if (! $actor->canAccessUnit($receipt->unit_id)) {
            throw ValidationException::withMessages([
                'attachments' => __('You do not have permission to upload documents to this unit receipt.'),
            ]);
        }

        return DB::transaction(function () use ($receipt, $files, $actor) {
            $stored = $this->attachmentService->storeForReceipt($receipt, $files, $actor);

            if (! empty($stored)) {
                $this->recordHistory(
                    $receipt,
                    ReceiptHistoryAction::AttachmentAdded,
                    $actor,
                    null,
                    null,
                    ['files' => collect($stored)->pluck('original_name')->all()]
                );
            }

            return $stored;
        });
    }

    public function removeAttachment(StockReceipt $receipt, ReceiptAttachment $attachment, User $actor): void
    {
        if (! $actor->canAccessUnit($receipt->unit_id) || $attachment->stock_receipt_id !== $receipt->id) {
            throw ValidationException::withMessages([
                'attachment' => __('Attachment does not belong to this receipt or you lack access.'),
            ]);
        }

        DB::transaction(function () use ($receipt, $attachment, $actor) {
            $name = $attachment->original_name;
            $this->attachmentService->deleteAttachment($attachment);

            $this->recordHistory($receipt, ReceiptHistoryAction::AttachmentRemoved, $actor, null, ['file' => $name], null);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @return array{0: float, 1: float, 2: float}
     */
    protected function applyReceiptLines(StockReceipt $receipt, Unit $unit, array $lines, User $actor): array
    {
        $sortedLines = collect($lines)->sortBy('item_id')->values()->all();

        $totalSubtotal = 0.0;
        $totalVat = 0.0;
        $grandTotal = 0.0;

        foreach ($sortedLines as $line) {
            $itemId = (int) $line['item_id'];
            $qty = round((float) $line['qty'], 3);
            $unitPrice = round((float) $line['unit_price'], 4);
            $vatRate = round((float) ($line['vat_rate'] ?? 0), 2);

            $lineSubtotal = round($qty * $unitPrice, 2);
            $lineVat = round($lineSubtotal * ($vatRate / 100), 2);
            $lineTotal = round($lineSubtotal + $lineVat, 2);

            $receiptItem = StockReceiptItem::query()->create([
                'stock_receipt_id' => $receipt->id,
                'item_id' => $itemId,
                'original_qty' => $qty,
                'effective_qty' => $qty,
                'issued_qty' => 0,
                'remaining_qty' => $qty,
                'unit_price' => $unitPrice,
                'effective_unit_price' => $unitPrice,
                'vat_rate' => $vatRate,
                'subtotal_amount' => $lineSubtotal,
                'vat_amount' => $lineVat,
                'total_amount' => $lineTotal,
            ]);

            $stock = $this->ledgerService->lockOrCreateStock($unit->id, $itemId);
            $stockAfter = $this->ledgerService->applyStockDelta($stock, $qty, $lineSubtotal);
            $stockAfter = $this->ledgerService->syncFromActiveLots($stockAfter, $unit);

            $this->ledgerService->recordMovement(
                $unit->id,
                $itemId,
                $receipt->receipt_date->toDateString(),
                MovementType::Receipt,
                StockReceipt::class,
                $receipt->id,
                $receipt->code,
                $receiptItem->id,
                $qty,
                $unitPrice,
                $lineSubtotal,
                $stockAfter,
                $actor->id
            );

            $totalSubtotal = round($totalSubtotal + $lineSubtotal, 2);
            $totalVat = round($totalVat + $lineVat, 2);
            $grandTotal = round($grandTotal + $lineTotal, 2);
        }

        return [$totalSubtotal, $totalVat, $grandTotal];
    }

    public function snapshotReceipt(StockReceipt $receipt): array
    {
        $receipt->loadMissing('items.item:id,code,name');

        return [
            'code' => $receipt->code,
            'unit_id' => $receipt->unit_id,
            'receipt_date' => $receipt->receipt_date?->toDateString(),
            'reason' => $receipt->reason?->value,
            'source_doc_type' => $receipt->source_doc_type?->value,
            'source_doc_no' => $receipt->source_doc_no,
            'deliverer_name' => $receipt->deliverer_name,
            'deliverer_address' => $receipt->deliverer_address,
            'status' => $receipt->status?->value,
            'total_amount' => (float) $receipt->total_amount,
            'items' => $receipt->items->map(fn (StockReceiptItem $item) => [
                'item_id' => $item->item_id,
                'item_name' => $item->item?->name,
                'original_qty' => (float) $item->original_qty,
                'effective_qty' => (float) $item->effective_qty,
                'unit_price' => (float) $item->unit_price,
                'effective_unit_price' => (float) $item->effective_unit_price,
                'vat_rate' => (float) $item->vat_rate,
            ])->values()->all(),
        ];
    }

    public function recordHistory(
        StockReceipt $receipt,
        ReceiptHistoryAction $action,
        User $actor,
        ?string $reason = null,
        ?array $beforeData = null,
        ?array $afterData = null
    ): ReceiptHistory {
        return ReceiptHistory::query()->create([
            'stock_receipt_id' => $receipt->id,
            'action' => $action,
            'changed_by' => $actor->id,
            'reason' => $reason,
            'before_data' => $beforeData,
            'after_data' => $afterData,
            'created_at' => now(),
        ]);
    }
}
