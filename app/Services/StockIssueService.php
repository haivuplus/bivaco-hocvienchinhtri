<?php

namespace App\Services;

use App\Enums\CostingMethod;
use App\Enums\IssueReason;
use App\Enums\IssueStatus;
use App\Enums\MovementType;
use App\Enums\ReceiptStatus;
use App\Models\Item;
use App\Models\StockIssue;
use App\Models\StockIssueAllocation;
use App\Models\StockIssueItem;
use App\Models\StockReceiptItem;
use App\Models\Unit;
use App\Models\UnitItemStock;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockIssueService
{
    public function __construct(
        private WarehouseCodeGenerator $codeGenerator,
        private StockLedgerService $ledgerService,
    ) {}

    public function paginate(array $filters, ?User $user): LengthAwarePaginator
    {
        return StockIssue::query()
            ->forUserUnit($user)
            ->with([
                'unit:id,code,name,costing_method',
                'destinationUnit:id,code,name',
                'creator:id,name',
                'allocations.item:id,code,name,unit_of_measure',
                'allocations.receiptItem.receipt:id,code,receipt_date',
            ])
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('source_doc_no', 'like', "%{$search}%")
                        ->orWhereHas('items.item', fn ($iq) => $iq->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
                });
            })
            ->when($filters['unit_id'] ?? null, fn ($query, $unitId) => $query->where('unit_id', $unitId))
            ->when($filters['item_id'] ?? null, fn ($query, $itemId) => $query->whereHas('items', fn ($iq) => $iq->where('item_id', $itemId)))
            ->when($filters['reason'] ?? null, fn ($query, string $reason) => $query->where('reason', $reason))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['from_date'] ?? null, fn ($query, string $from) => $query->whereDate('issue_date', '>=', $from))
            ->when($filters['to_date'] ?? null, fn ($query, string $to) => $query->whereDate('issue_date', '<=', $to))
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * Get open receipt lots with positive remaining quantity for a unit and item.
     */
    public function availableLots(int $unitId, int $itemId, ?string $search = null, int $perPage = 20): Paginator
    {
        $term = trim((string) $search);

        return StockReceiptItem::query()
            ->join('stock_receipts', 'stock_receipts.id', '=', 'stock_receipt_items.stock_receipt_id')
            ->where('stock_receipts.unit_id', $unitId)
            ->where('stock_receipts.status', ReceiptStatus::Active->value)
            ->where('stock_receipt_items.item_id', $itemId)
            ->where('stock_receipt_items.remaining_qty', '>', 0)
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($sub) use ($term) {
                    $sub->where('stock_receipts.code', 'like', "%{$term}%")
                        ->orWhere('stock_receipts.source_doc_no', 'like', "%{$term}%");
                });
            })
            ->select('stock_receipt_items.*')
            ->with('receipt:id,code,receipt_date')
            ->orderBy('stock_receipts.receipt_date')
            ->orderBy('stock_receipts.id')
            ->orderBy('stock_receipt_items.id')
            ->simplePaginate($perPage);
    }

    /**
     * Simulate lot breakdown before creating an issue (displays multiple FIFO lines cleanly).
     *
     * @param  array<int, array<string, mixed>>  $lines
     */
    public function previewAllocation(int $unitId, array $lines, ?string $requestedMethod = null): array
    {
        $unit = Unit::query()->findOrFail($unitId);
        $method = $this->resolveCostingMethod($unit, $requestedMethod);

        $itemIds = collect($lines)->pluck('item_id')->filter()->unique()->values()->all();
        $itemsById = Item::query()->whereIn('id', $itemIds)->get()->keyBy('id');
        $stocksByItem = UnitItemStock::query()
            ->where('unit_id', $unitId)
            ->whereIn('item_id', $itemIds)
            ->get()
            ->keyBy('item_id');

        $previewLines = [];
        $allocationRows = [];
        $totalAmount = 0.0;
        $hasShortage = false;

        foreach ($lines as $line) {
            $itemId = (int) ($line['item_id'] ?? 0);
            $qty = round((float) ($line['qty'] ?? 0), 3);
            $requestedLotId = isset($line['requested_receipt_item_id']) && $line['requested_receipt_item_id'] !== ''
                ? (int) $line['requested_receipt_item_id']
                : null;

            $item = $itemsById->get($itemId);
            if (! $item || $qty <= 0) {
                continue;
            }

            $stock = $stocksByItem->get($itemId);
            $onHand = round((float) ($stock?->on_hand_qty ?? 0), 3);

            $plan = $this->buildAllocationPlan($unit, $item, $qty, $method, $requestedLotId, $stock, false);

            if ($plan['shortage'] > 0.0005) {
                $hasShortage = true;
            }

            $totalAmount = round($totalAmount + $plan['total_amount'], 2);

            $previewLines[] = [
                'item_id' => $item->id,
                'item_code' => $item->code,
                'item_name' => $item->name,
                'unit_of_measure' => $item->unit_of_measure,
                'on_hand_qty' => $onHand,
                'requested_qty' => $qty,
                'avg_unit_cost' => $plan['avg_unit_cost'],
                'total_amount' => $plan['total_amount'],
                'shortage_qty' => $plan['shortage'],
            ];

            foreach ($plan['allocations'] as $alloc) {
                $allocationRows[] = array_merge($alloc, [
                    'item_id' => $item->id,
                    'item_code' => $item->code,
                    'item_name' => $item->name,
                    'unit_of_measure' => $item->unit_of_measure,
                ]);
            }
        }

        return [
            'costing_method' => $method->value,
            'costing_method_label' => $method->label(),
            'lines' => $previewLines,
            'allocations' => $allocationRows,
            'total_amount' => $totalAmount,
            'has_shortage' => $hasShortage,
        ];
    }

    public function create(array $data, User $actor): StockIssue
    {
        $unitId = (int) $data['unit_id'];

        if (! $actor->canAccessUnit($unitId)) {
            throw ValidationException::withMessages([
                'unit_id' => __('You do not have permission to create issues for this unit.'),
            ]);
        }

        if (($data['reason'] ?? null) === IssueReason::TransferToUnit->value) {
            if (empty($data['destination_unit_id'])) {
                throw ValidationException::withMessages([
                    'destination_unit_id' => __('Please select a receiving unit for an internal transfer issue.'),
                ]);
            }

            if ((int) $data['destination_unit_id'] === $unitId) {
                throw ValidationException::withMessages([
                    'destination_unit_id' => __('Receiving unit must differ from the issuing unit.'),
                ]);
            }
        }

        return DB::transaction(function () use ($data, $actor, $unitId) {
            $unit = Unit::query()->lockForUpdate()->findOrFail($unitId);
            $method = $this->resolveCostingMethod($unit, $data['costing_method'] ?? null);

            $sortedLines = collect($data['items'])->sortBy('item_id')->values()->all();
            $rawItemIds = collect($sortedLines)->pluck('item_id')->map(fn ($id) => (int) $id);
            if ($rawItemIds->count() !== $rawItemIds->unique()->count()) {
                throw ValidationException::withMessages([
                    'items' => __('Duplicate items are not allowed in the same issue voucher.'),
                ]);
            }

            $itemIds = $rawItemIds->unique()->values()->all();
            $itemsById = Item::query()->whereIn('id', $itemIds)->get()->keyBy('id');

            $code = $this->codeGenerator->next('stock_issues', 'PX');

            $issue = StockIssue::query()->create([
                'code' => $code,
                'unit_id' => $unit->id,
                'issue_date' => $data['issue_date'],
                'reason' => $data['reason'],
                'destination_unit_id' => ($data['reason'] === IssueReason::TransferToUnit->value)
                    ? ($data['destination_unit_id'] ?? null)
                    : null,
                'source_doc_no' => $data['source_doc_no'] ?? null,
                'receiver_name' => $data['receiver_name'] ?? null,
                'receiver_address' => $data['receiver_address'] ?? null,
                'costing_method' => $method,
                'note' => $data['note'] ?? null,
                'total_cogs_amount' => 0,
                'cogs_adjustment_amount' => 0,
                'status' => IssueStatus::Active,
                'created_by' => $actor->id,
            ]);

            $totalCogs = 0.0;

            foreach ($sortedLines as $line) {
                $itemId = (int) $line['item_id'];
                $qty = round((float) $line['qty'], 3);
                $requestedLotId = isset($line['requested_receipt_item_id']) && $line['requested_receipt_item_id'] !== ''
                    ? (int) $line['requested_receipt_item_id']
                    : null;

                $item = $itemsById->get($itemId) ?? Item::query()->findOrFail($itemId);
                $stock = $this->ledgerService->lockOrCreateStock($unit->id, $item->id);

                $plan = $this->buildAllocationPlan($unit, $item, $qty, $method, $requestedLotId, $stock, true);

                if ($plan['shortage'] > 0.0005) {
                    throw ValidationException::withMessages([
                        'items' => __('Insufficient stock for item :item (shortage: :qty).', [
                            'item' => $item->name,
                            'qty' => format_qty($plan['shortage']),
                        ]),
                    ]);
                }

                $issueItem = StockIssueItem::query()->create([
                    'stock_issue_id' => $issue->id,
                    'item_id' => $item->id,
                    'requested_qty' => $qty,
                    'requested_receipt_item_id' => $method === CostingMethod::SpecificLot ? $requestedLotId : null,
                    'avg_unit_cost' => $plan['avg_unit_cost'],
                    'total_amount' => $plan['total_amount'],
                    'cogs_adjustment_amount' => 0,
                ]);

                foreach ($plan['allocations'] as $alloc) {
                    /** @var StockReceiptItem $lot */
                    $lot = $alloc['lot_model'];
                    $allocQty = $alloc['qty'];

                    $lot->update([
                        'issued_qty' => round((float) $lot->issued_qty + $allocQty, 3),
                        'remaining_qty' => round((float) $lot->remaining_qty - $allocQty, 3),
                    ]);

                    StockIssueAllocation::query()->create([
                        'stock_issue_id' => $issue->id,
                        'stock_issue_item_id' => $issueItem->id,
                        'stock_receipt_item_id' => $lot->id,
                        'item_id' => $item->id,
                        'qty' => $allocQty,
                        'unit_price' => $alloc['unit_price'],
                        'amount' => $alloc['amount'],
                        'cogs_adjustment_amount' => 0,
                    ]);
                }

                $stockAfter = $this->ledgerService->applyStockDelta($stock, -$qty, -$plan['total_amount']);
                $stockAfter = $this->ledgerService->syncFromActiveLots($stockAfter, $unit);

                $this->ledgerService->recordMovement(
                    $unit->id,
                    $item->id,
                    $issue->issue_date->toDateString(),
                    MovementType::Issue,
                    StockIssue::class,
                    $issue->id,
                    $issue->code,
                    $plan['allocations'][0]['stock_receipt_item_id'] ?? null,
                    -$qty,
                    $plan['avg_unit_cost'],
                    -$plan['total_amount'],
                    $stockAfter,
                    $actor->id
                );

                $totalCogs = round($totalCogs + $plan['total_amount'], 2);
            }

            $issue->update(['total_cogs_amount' => $totalCogs]);

            return $issue->fresh(['unit', 'destinationUnit', 'items.item', 'allocations.receiptItem.receipt']);
        });
    }

    public function cancel(StockIssue $issue, string $reason, User $actor): StockIssue
    {
        if (! $actor->canAccessUnit($issue->unit_id)) {
            throw ValidationException::withMessages([
                'issue' => __('You do not have permission to cancel issues for this unit.'),
            ]);
        }

        return DB::transaction(function () use ($issue, $reason, $actor) {
            $lockedIssue = StockIssue::query()->lockForUpdate()->findOrFail($issue->id);

            if ($lockedIssue->isCancelled()) {
                throw ValidationException::withMessages([
                    'issue' => __('This issue voucher is already cancelled.'),
                ]);
            }

            if ($lockedIssue->linkedReceipts()->where('status', ReceiptStatus::Active->value)->exists()) {
                throw ValidationException::withMessages([
                    'issue' => __('Cannot cancel an issue voucher that is already linked to an active receiving unit receipt.'),
                ]);
            }

            $unit = Unit::query()->lockForUpdate()->findOrFail($lockedIssue->unit_id);
            $allocations = $lockedIssue->allocations()->orderBy('stock_receipt_item_id')->lockForUpdate()->get();
            $issueItems = $lockedIssue->items()->orderBy('item_id')->get();

            foreach ($allocations as $alloc) {
                if ($alloc->stock_receipt_item_id) {
                    $lot = StockReceiptItem::query()->lockForUpdate()->findOrFail($alloc->stock_receipt_item_id);
                    $lot->update([
                        'issued_qty' => max(0, round((float) $lot->issued_qty - (float) $alloc->qty, 3)),
                        'remaining_qty' => round((float) $lot->remaining_qty + (float) $alloc->qty, 3),
                    ]);
                }
            }

            foreach ($issueItems as $issueItem) {
                $stock = $this->ledgerService->lockOrCreateStock($unit->id, $issueItem->item_id);
                $restoreQty = (float) $issueItem->requested_qty;
                $restoreVal = round((float) $issueItem->total_amount + (float) $issueItem->cogs_adjustment_amount, 2);

                $stockAfter = $this->ledgerService->applyStockDelta($stock, $restoreQty, $restoreVal);
                $stockAfter = $this->ledgerService->syncFromActiveLots($stockAfter, $unit);

                $this->ledgerService->recordMovement(
                    $unit->id,
                    $issueItem->item_id,
                    $lockedIssue->issue_date->toDateString(),
                    MovementType::IssueCancel,
                    StockIssue::class,
                    $lockedIssue->id,
                    $lockedIssue->code,
                    null,
                    $restoreQty,
                    (float) $issueItem->avg_unit_cost,
                    $restoreVal,
                    $stockAfter,
                    $actor->id
                );
            }

            $lockedIssue->update([
                'status' => IssueStatus::Cancelled,
                'cancelled_by' => $actor->id,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            return $lockedIssue->fresh(['unit', 'items.item', 'allocations']);
        });
    }

    /**
     * Resolve effective costing method for an issue based on unit policy and optional specific-lot picking.
     */
    protected function resolveCostingMethod(Unit $unit, ?string $requestedMethod): CostingMethod
    {
        if ($requestedMethod === CostingMethod::SpecificLot->value) {
            return CostingMethod::SpecificLot;
        }

        return $unit->costing_method ?? CostingMethod::Fifo;
    }

    /**
     * Compute lot allocation rows (splitting FIFO across multiple receipt lots when needed).
     */
    protected function buildAllocationPlan(
        Unit $unit,
        Item $item,
        float $requestedQty,
        CostingMethod $method,
        ?int $requestedLotId,
        ?UnitItemStock $stock,
        bool $lockForUpdate
    ): array {
        $onHand = round((float) ($stock?->on_hand_qty ?? 0), 3);

        if ($requestedQty > $onHand + 0.0005 && $method === CostingMethod::WeightedAverage) {
            return [
                'allocations' => [],
                'avg_unit_cost' => (float) ($stock?->avg_unit_cost ?? 0),
                'total_amount' => 0.0,
                'shortage' => round($requestedQty - max(0, $onHand), 3),
            ];
        }

        $lotsQuery = StockReceiptItem::query()
            ->join('stock_receipts', 'stock_receipts.id', '=', 'stock_receipt_items.stock_receipt_id')
            ->where('stock_receipts.unit_id', $unit->id)
            ->where('stock_receipts.status', ReceiptStatus::Active->value)
            ->where('stock_receipt_items.item_id', $item->id)
            ->where('stock_receipt_items.remaining_qty', '>', 0)
            ->select('stock_receipt_items.*')
            ->with('receipt:id,code,receipt_date');

        if ($method === CostingMethod::SpecificLot) {
            if (! $requestedLotId) {
                throw ValidationException::withMessages([
                    'items' => __('Please choose a specific receipt lot for item :item.', ['item' => $item->name]),
                ]);
            }

            $lotsQuery->where('stock_receipt_items.id', $requestedLotId);
        } else {
            $lotsQuery
                ->orderBy('stock_receipts.receipt_date')
                ->orderBy('stock_receipts.id')
                ->orderBy('stock_receipt_items.id');
        }

        if ($lockForUpdate) {
            $lotsQuery->lockForUpdate();
        }

        $lots = $lotsQuery->get();

        $remainingNeeded = $requestedQty;
        $allocations = [];
        $totalAmount = 0.0;

        $isWeightedAvg = $method === CostingMethod::WeightedAverage;
        $waAvgCost = round((float) ($stock?->avg_unit_cost ?? 0), 4);
        $waLineTotal = abs($requestedQty - $onHand) < 0.0005
            ? round((float) ($stock?->total_value ?? 0), 2)
            : round($requestedQty * $waAvgCost, 2);
        $waAssignedValue = 0.0;

        foreach ($lots as $index => $lot) {
            if ($remainingNeeded <= 0.0005) {
                break;
            }

            $available = round((float) $lot->remaining_qty, 3);
            if ($available <= 0) {
                continue;
            }

            $take = min($remainingNeeded, $available);
            $unitPrice = $isWeightedAvg ? $waAvgCost : round((float) $lot->effective_unit_price, 4);

            $remainingNeeded = round($remainingNeeded - $take, 3);

            if ($isWeightedAvg) {
                if ($remainingNeeded <= 0.0005) {
                    $amount = round($waLineTotal - $waAssignedValue, 2);
                } else {
                    $amount = round($take * $waAvgCost, 2);
                    $waAssignedValue = round($waAssignedValue + $amount, 2);
                }
            } else {
                $amount = round($take * $unitPrice, 2);
            }

            $totalAmount = round($totalAmount + $amount, 2);

            $allocations[] = [
                'stock_receipt_item_id' => $lot->id,
                'receipt_code' => $lot->receipt?->code,
                'receipt_date' => $lot->receipt?->receipt_date?->format('d/m/Y'),
                'lot_available_qty' => $available,
                'qty' => $take,
                'unit_price' => $unitPrice,
                'amount' => $amount,
                'lot_model' => $lot,
            ];
        }

        $allocatedQty = round($requestedQty - $remainingNeeded, 3);
        $avgUnitCost = $allocatedQty > 0 ? round($totalAmount / $allocatedQty, 4) : 0.0;

        return [
            'allocations' => $allocations,
            'avg_unit_cost' => $avgUnitCost,
            'total_amount' => $totalAmount,
            'shortage' => max(0.0, $remainingNeeded),
        ];
    }
}
