<?php

namespace App\Services;

use App\Enums\AdjustmentStatus;
use App\Enums\AdjustmentType;
use App\Enums\CostingMethod;
use App\Enums\DiscrepancyStatus;
use App\Enums\IssueStatus;
use App\Enums\MovementType;
use App\Enums\ReceiptHistoryAction;
use App\Enums\ReceiptStatus;
use App\Models\InventoryDiscrepancy;
use App\Models\ReceiptAdjustment;
use App\Models\ReceiptAdjustmentIssueImpact;
use App\Models\ReceiptAdjustmentItem;
use App\Models\StockIssueAllocation;
use App\Models\StockIssueItem;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use App\Models\StockReceiptItem;
use App\Models\Unit;
use App\Models\UnitItemStock;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReceiptAdjustmentService
{
    public function __construct(
        private WarehouseCodeGenerator $codeGenerator,
        private StockLedgerService $ledgerService,
        private StockReceiptService $receiptService,
    ) {}

    public function paginateAdjustments(array $filters, ?User $user): LengthAwarePaginator
    {
        return ReceiptAdjustment::query()
            ->forUserUnit($user)
            ->with([
                'originalReceipt:id,code,receipt_date',
                'unit:id,code,name',
                'creator:id,name',
                'approver:id,name',
            ])
            ->withCount('items')
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhereHas('originalReceipt', fn ($rq) => $rq->where('code', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['unit_id'] ?? null, fn ($query, $unitId) => $query->where('unit_id', $unitId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();
    }

    /**
     * Simulate quantity and unit-price adjustments against current stock, lot remaining,
     * and all downstream issue vouchers without modifying database state.
     *
     * @param  array<int, array<string, mixed>>  $lineInputs
     */
    public function simulate(StockReceipt $receipt, array $lineInputs): array
    {
        if ($receipt->isCancelled()) {
            throw ValidationException::withMessages([
                'receipt' => __('Cannot adjust a cancelled receipt.'),
            ]);
        }

        $unit = Unit::query()->findOrFail($receipt->unit_id);
        $receiptItemsById = $receipt->items()->with('item')->get()->keyBy('id');

        $simulatedLines = [];
        $allImpacts = [];
        $impactedIssueIds = [];
        $totalInventoryDelta = 0.0;
        $totalCogsDelta = 0.0;
        $hasDiscrepancy = false;
        $hasQtyChange = false;
        $hasPriceChange = false;

        foreach ($lineInputs as $input) {
            $receiptItemId = (int) ($input['stock_receipt_item_id'] ?? 0);
            /** @var StockReceiptItem|null $lot */
            $lot = $receiptItemsById->get($receiptItemId);
            if (! $lot) {
                continue;
            }

            $oldQty = round((float) $lot->effective_qty, 3);
            $newQty = round((float) $input['new_qty'], 3);
            $qtyDelta = round($newQty - $oldQty, 3);

            $oldPrice = round((float) $lot->effective_unit_price, 4);
            $newPrice = round((float) $input['new_unit_price'], 4);
            $priceDelta = round($newPrice - $oldPrice, 4);

            if (abs($qtyDelta) < 0.0005 && abs($priceDelta) < 0.0001) {
                continue;
            }

            if (abs($qtyDelta) >= 0.0005) {
                $hasQtyChange = true;
            }
            if (abs($priceDelta) >= 0.0001) {
                $hasPriceChange = true;
            }

            $unitStock = UnitItemStock::query()
                ->where('unit_id', $receipt->unit_id)
                ->where('item_id', $lot->item_id)
                ->first();

            $issuedQty = round((float) $lot->issued_qty, 3);
            $lotRemaining = round((float) $lot->remaining_qty, 3);
            $unitOnHand = max(0.0, round((float) ($unitStock?->on_hand_qty ?? 0), 3));

            if ($qtyDelta >= 0) {
                $appliedStockQtyDelta = $qtyDelta;
                $shortageDiscrepancyQty = 0.0;
            } else {
                $deductRequested = abs($qtyDelta);
                $maxAdjustable = min($lotRemaining, $unitOnHand);
                $appliedDeduct = min($deductRequested, $maxAdjustable);
                $appliedStockQtyDelta = -round($appliedDeduct, 3);
                $shortageDiscrepancyQty = round($deductRequested - $appliedDeduct, 3);

                if ($shortageDiscrepancyQty > 0.0005) {
                    $hasDiscrepancy = true;
                }
            }

            $newEffectiveQty = round($oldQty + $appliedStockQtyDelta, 3);
            $newRemainingQty = max(0.0, round($lotRemaining + $appliedStockQtyDelta, 3));

            if ($unit->costing_method === CostingMethod::WeightedAverage) {
                $waResult = $this->simulateWeightedAverageImpacts($receipt, $lot, $newEffectiveQty, $newPrice, $unitStock);
                $inventoryValueDelta = $waResult['inventory_value_delta'];
                $cogsValueDelta = $waResult['cogs_value_delta'];
                $lineImpacts = $waResult['impacts'];
            } else {
                $oldRemainingVal = round($lotRemaining * $oldPrice, 2);
                $newRemainingVal = round($newRemainingQty * $newPrice, 2);
                $inventoryValueDelta = round($newRemainingVal - $oldRemainingVal, 2);

                $lineImpacts = [];
                $cogsValueDelta = 0.0;

                if (abs($priceDelta) >= 0.0001) {
                    $allocations = StockIssueAllocation::query()
                        ->where('stock_receipt_item_id', $lot->id)
                        ->whereHas('issue', fn ($q) => $q->where('status', IssueStatus::Active->value))
                        ->with('issue:id,code,issue_date')
                        ->orderBy('id')
                        ->get();

                    foreach ($allocations as $alloc) {
                        $affectedQty = round((float) $alloc->qty, 3);
                        $cogsDelta = round($affectedQty * $priceDelta, 2);
                        $cogsValueDelta = round($cogsValueDelta + $cogsDelta, 2);

                        $lineImpacts[] = [
                            'stock_receipt_item_id' => $lot->id,
                            'stock_issue_id' => $alloc->stock_issue_id,
                            'stock_issue_allocation_id' => $alloc->id,
                            'issue_code' => $alloc->issue?->code,
                            'issue_date' => $alloc->issue?->issue_date?->format('d/m/Y'),
                            'affected_qty' => $affectedQty,
                            'old_unit_cost' => $oldPrice,
                            'new_unit_cost' => $newPrice,
                            'cogs_delta' => $cogsDelta,
                        ];
                    }
                }
            }

            foreach ($lineImpacts as $impact) {
                $impactedIssueIds[$impact['stock_issue_id']] = true;
                $allImpacts[] = $impact;
            }

            $totalInventoryDelta = round($totalInventoryDelta + $inventoryValueDelta, 2);
            $totalCogsDelta = round($totalCogsDelta + $cogsValueDelta, 2);

            $simulatedLines[] = [
                'stock_receipt_item_id' => $lot->id,
                'item_id' => $lot->item_id,
                'item_code' => $lot->item?->code,
                'item_name' => $lot->item?->name,
                'unit_of_measure' => $lot->item?->unit_of_measure,
                'old_qty' => $oldQty,
                'new_qty' => $newQty,
                'qty_delta' => $qtyDelta,
                'issued_qty_snapshot' => $issuedQty,
                'lot_remaining_snapshot' => $lotRemaining,
                'applied_stock_qty_delta' => $appliedStockQtyDelta,
                'shortage_discrepancy_qty' => $shortageDiscrepancyQty,
                'old_unit_price' => $oldPrice,
                'new_unit_price' => $newPrice,
                'price_delta' => $priceDelta,
                'inventory_value_delta' => $inventoryValueDelta,
                'cogs_value_delta' => $cogsValueDelta,
                'impacts' => $lineImpacts,
            ];
        }

        if (empty($simulatedLines)) {
            throw ValidationException::withMessages([
                'items' => __('Please modify at least one line quantity or unit price to create an adjustment.'),
            ]);
        }

        $adjustmentType = match (true) {
            $hasQtyChange && $hasPriceChange => AdjustmentType::Both,
            $hasQtyChange => AdjustmentType::Quantity,
            default => AdjustmentType::UnitPrice,
        };

        return [
            'costing_method' => $unit->costing_method->value,
            'costing_method_label' => $unit->costing_method->label(),
            'adjustment_type' => $adjustmentType,
            'has_discrepancy' => $hasDiscrepancy,
            'total_inventory_value_delta' => $totalInventoryDelta,
            'total_cogs_delta' => $totalCogsDelta,
            'affected_issue_count' => count($impactedIssueIds),
            'lines' => $simulatedLines,
            'impacts_preview' => array_slice($allImpacts, 0, 50),
            'total_impacts_count' => count($allImpacts),
        ];
    }

    public function createRequest(StockReceipt $receipt, array $data, User $actor): ReceiptAdjustment
    {
        if (! $actor->canAccessUnit($receipt->unit_id)) {
            throw ValidationException::withMessages([
                'receipt' => __('You do not have permission to create adjustments for this unit.'),
            ]);
        }

        $hasPending = ReceiptAdjustment::query()
            ->where('original_receipt_id', $receipt->id)
            ->where('status', AdjustmentStatus::Pending->value)
            ->exists();

        if ($hasPending) {
            throw ValidationException::withMessages([
                'receipt' => __('This receipt already has a pending adjustment awaiting approval.'),
            ]);
        }

        $simulation = $this->simulate($receipt, $data['items']);

        return DB::transaction(function () use ($receipt, $data, $actor, $simulation) {
            $code = $this->codeGenerator->next('receipt_adjustments', 'DC');

            $adjustment = ReceiptAdjustment::query()->create([
                'code' => $code,
                'original_receipt_id' => $receipt->id,
                'unit_id' => $receipt->unit_id,
                'adjustment_type' => $simulation['adjustment_type'],
                'reason' => $data['reason'],
                'status' => AdjustmentStatus::Pending,
                'has_discrepancy' => $simulation['has_discrepancy'],
                'total_inventory_value_delta' => $simulation['total_inventory_value_delta'],
                'total_cogs_delta' => $simulation['total_cogs_delta'],
                'affected_issue_count' => $simulation['affected_issue_count'],
                'created_by' => $actor->id,
            ]);

            foreach ($simulation['lines'] as $line) {
                ReceiptAdjustmentItem::query()->create([
                    'receipt_adjustment_id' => $adjustment->id,
                    'stock_receipt_item_id' => $line['stock_receipt_item_id'],
                    'item_id' => $line['item_id'],
                    'old_qty' => $line['old_qty'],
                    'new_qty' => $line['new_qty'],
                    'qty_delta' => $line['qty_delta'],
                    'issued_qty_snapshot' => $line['issued_qty_snapshot'],
                    'lot_remaining_snapshot' => $line['lot_remaining_snapshot'],
                    'applied_stock_qty_delta' => $line['applied_stock_qty_delta'],
                    'shortage_discrepancy_qty' => $line['shortage_discrepancy_qty'],
                    'old_unit_price' => $line['old_unit_price'],
                    'new_unit_price' => $line['new_unit_price'],
                    'price_delta' => $line['price_delta'],
                    'inventory_value_delta' => $line['inventory_value_delta'],
                    'cogs_value_delta' => $line['cogs_value_delta'],
                ]);
            }

            return $adjustment->fresh(['originalReceipt', 'unit', 'items.item', 'creator']);
        });
    }

    public function approve(ReceiptAdjustment $adjustment, ?string $note, User $actor): ReceiptAdjustment
    {
        if (! $actor->canAccessUnit($adjustment->unit_id)) {
            throw ValidationException::withMessages([
                'adjustment' => __('You do not have permission to approve adjustments for this unit.'),
            ]);
        }

        if ((int) $adjustment->created_by === (int) $actor->id) {
            throw ValidationException::withMessages([
                'adjustment' => __('Segregation of duties: you cannot approve an adjustment request that you created.'),
            ]);
        }

        return DB::transaction(function () use ($adjustment, $note, $actor) {
            $lockedAdjustment = ReceiptAdjustment::query()->lockForUpdate()->findOrFail($adjustment->id);

            if ($lockedAdjustment->status !== AdjustmentStatus::Pending) {
                throw ValidationException::withMessages([
                    'adjustment' => __('Only pending adjustments can be approved.'),
                ]);
            }

            $receipt = StockReceipt::query()->lockForUpdate()->findOrFail($lockedAdjustment->original_receipt_id);
            $unit = Unit::query()->lockForUpdate()->findOrFail($lockedAdjustment->unit_id);

            $adjustmentItems = $lockedAdjustment->items()
                ->orderBy('item_id')
                ->lockForUpdate()
                ->get();

            $lineInputs = $adjustmentItems->map(fn (ReceiptAdjustmentItem $item) => [
                'stock_receipt_item_id' => $item->stock_receipt_item_id,
                'new_qty' => (float) $item->new_qty,
                'new_unit_price' => (float) $item->new_unit_price,
            ])->all();

            // Lock all involved lots and stocks before re-simulating to guarantee concurrency safety
            $lotIds = $adjustmentItems->pluck('stock_receipt_item_id')->all();
            StockReceiptItem::query()->whereIn('id', $lotIds)->orderBy('id')->lockForUpdate()->get();

            $itemIds = $adjustmentItems->pluck('item_id')->unique()->sort()->values()->all();
            foreach ($itemIds as $itemId) {
                $this->ledgerService->lockOrCreateStock($unit->id, $itemId);
            }

            $simulation = $this->simulate($receipt, $lineInputs);
            $simulatedByLotId = collect($simulation['lines'])->keyBy('stock_receipt_item_id');

            $impactRowsToInsert = [];
            $issueDeltas = [];
            $issueItemDeltas = [];
            $allocationDeltas = [];
            $now = now();

            foreach ($adjustmentItems as $adjItem) {
                $sim = $simulatedByLotId->get($adjItem->stock_receipt_item_id);
                if (! $sim) {
                    continue;
                }

                $adjItem->update([
                    'issued_qty_snapshot' => $sim['issued_qty_snapshot'],
                    'lot_remaining_snapshot' => $sim['lot_remaining_snapshot'],
                    'applied_stock_qty_delta' => $sim['applied_stock_qty_delta'],
                    'shortage_discrepancy_qty' => $sim['shortage_discrepancy_qty'],
                    'inventory_value_delta' => $sim['inventory_value_delta'],
                    'cogs_value_delta' => $sim['cogs_value_delta'],
                ]);

                $lot = StockReceiptItem::query()->lockForUpdate()->findOrFail($adjItem->stock_receipt_item_id);
                $newEffectiveQty = round((float) $lot->effective_qty + (float) $sim['applied_stock_qty_delta'], 3);
                $newRemainingQty = max(0.0, round((float) $lot->remaining_qty + (float) $sim['applied_stock_qty_delta'], 3));
                $newUnitPrice = (float) $sim['new_unit_price'];

                $newSubtotal = round($newEffectiveQty * $newUnitPrice, 2);
                $newVat = round($newSubtotal * ((float) $lot->vat_rate / 100), 2);
                $newTotal = round($newSubtotal + $newVat, 2);

                $lot->update([
                    'effective_qty' => $newEffectiveQty,
                    'remaining_qty' => $newRemainingQty,
                    'effective_unit_price' => $newUnitPrice,
                    'subtotal_amount' => $newSubtotal,
                    'vat_amount' => $newVat,
                    'total_amount' => $newTotal,
                ]);

                $stock = $this->ledgerService->lockOrCreateStock($unit->id, $lot->item_id);
                $stockAfter = $this->ledgerService->applyStockDelta(
                    $stock,
                    (float) $sim['applied_stock_qty_delta'],
                    (float) $sim['inventory_value_delta'],
                    true
                );
                $stockAfter = $this->ledgerService->syncFromActiveLots($stockAfter, $unit);

                if (abs((float) $sim['applied_stock_qty_delta']) >= 0.0005 || abs((float) $sim['inventory_value_delta']) >= 0.01) {
                    $movementType = abs((float) $sim['applied_stock_qty_delta']) >= 0.0005
                        ? MovementType::AdjustmentQty
                        : MovementType::AdjustmentValue;

                    $this->ledgerService->recordMovement(
                        $unit->id,
                        $lot->item_id,
                        $now->toDateString(),
                        $movementType,
                        ReceiptAdjustment::class,
                        $lockedAdjustment->id,
                        $lockedAdjustment->code,
                        $lot->id,
                        (float) $sim['applied_stock_qty_delta'],
                        $newUnitPrice,
                        (float) $sim['inventory_value_delta'],
                        $stockAfter,
                        $actor->id
                    );
                }

                foreach ($sim['impacts'] as $impact) {
                    $impactRowsToInsert[] = [
                        'receipt_adjustment_id' => $lockedAdjustment->id,
                        'receipt_adjustment_item_id' => $adjItem->id,
                        'stock_issue_id' => $impact['stock_issue_id'],
                        'stock_issue_allocation_id' => $impact['stock_issue_allocation_id'],
                        'affected_qty' => $impact['affected_qty'],
                        'old_unit_cost' => $impact['old_unit_cost'],
                        'new_unit_cost' => $impact['new_unit_cost'],
                        'cogs_delta' => $impact['cogs_delta'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    $issueId = $impact['stock_issue_id'];
                    $issueDeltas[$issueId] = round(($issueDeltas[$issueId] ?? 0.0) + $impact['cogs_delta'], 2);

                    if (! empty($impact['stock_issue_allocation_id'])) {
                        $allocId = $impact['stock_issue_allocation_id'];
                        $allocationDeltas[$allocId] = round(($allocationDeltas[$allocId] ?? 0.0) + $impact['cogs_delta'], 2);
                    }

                    $issueItemKey = $issueId.'_'.$lot->item_id;
                    $issueItemDeltas[$issueItemKey] = [
                        'stock_issue_id' => $issueId,
                        'item_id' => $lot->item_id,
                        'delta' => round(($issueItemDeltas[$issueItemKey]['delta'] ?? 0.0) + $impact['cogs_delta'], 2),
                    ];
                }

                if ((float) $sim['shortage_discrepancy_qty'] > 0.0005) {
                    $shortageQty = (float) $sim['shortage_discrepancy_qty'];
                    InventoryDiscrepancy::query()->create([
                        'code' => $this->codeGenerator->next('inventory_discrepancies', 'CL'),
                        'receipt_adjustment_id' => $lockedAdjustment->id,
                        'receipt_adjustment_item_id' => $adjItem->id,
                        'original_receipt_id' => $receipt->id,
                        'stock_receipt_item_id' => $lot->id,
                        'unit_id' => $unit->id,
                        'item_id' => $lot->item_id,
                        'shortage_qty' => $shortageQty,
                        'unit_cost' => $newUnitPrice,
                        'shortage_value' => round($shortageQty * $newUnitPrice, 2),
                        'status' => DiscrepancyStatus::Pending,
                    ]);
                }
            }

            // Bulk insert impact logs in chunks (handles 10 / 100 / 1000+ affected issues)
            foreach (array_chunk($impactRowsToInsert, 500) as $chunk) {
                ReceiptAdjustmentIssueImpact::query()->insert($chunk);
            }

            $this->applyBatchedCogsAdjustments($issueDeltas, $issueItemDeltas, $allocationDeltas);

            $lockedAdjustment->update([
                'status' => AdjustmentStatus::Approved,
                'has_discrepancy' => $simulation['has_discrepancy'],
                'total_inventory_value_delta' => $simulation['total_inventory_value_delta'],
                'total_cogs_delta' => $simulation['total_cogs_delta'],
                'affected_issue_count' => $simulation['affected_issue_count'],
                'approved_by' => $actor->id,
                'approved_at' => $now,
                'approval_note' => $note,
            ]);

            $this->receiptService->recordHistory(
                $receipt,
                ReceiptHistoryAction::Adjusted,
                $actor,
                $lockedAdjustment->reason,
                null,
                [
                    'adjustment_code' => $lockedAdjustment->code,
                    'inventory_value_delta' => $simulation['total_inventory_value_delta'],
                    'cogs_delta' => $simulation['total_cogs_delta'],
                    'affected_issue_count' => $simulation['affected_issue_count'],
                    'has_discrepancy' => $simulation['has_discrepancy'],
                ]
            );

            return $lockedAdjustment->fresh(['originalReceipt', 'unit', 'items.item', 'discrepancies', 'creator', 'approver']);
        });
    }

    public function reject(ReceiptAdjustment $adjustment, string $note, User $actor): ReceiptAdjustment
    {
        if (! $actor->canAccessUnit($adjustment->unit_id)) {
            throw ValidationException::withMessages([
                'adjustment' => __('You do not have permission to reject adjustments for this unit.'),
            ]);
        }

        if ((int) $adjustment->created_by === (int) $actor->id) {
            throw ValidationException::withMessages([
                'adjustment' => __('Segregation of duties: you cannot reject an adjustment request that you created.'),
            ]);
        }

        return DB::transaction(function () use ($adjustment, $note, $actor) {
            $lockedAdjustment = ReceiptAdjustment::query()->lockForUpdate()->findOrFail($adjustment->id);

            if ($lockedAdjustment->status !== AdjustmentStatus::Pending) {
                throw ValidationException::withMessages([
                    'adjustment' => __('Only pending adjustments can be rejected.'),
                ]);
            }

            $lockedAdjustment->update([
                'status' => AdjustmentStatus::Rejected,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'approval_note' => $note,
            ]);

            return $lockedAdjustment->fresh(['originalReceipt', 'unit', 'items.item', 'creator', 'approver']);
        });
    }

    /**
     * Replay chronological receipts and issues for a Weighted Average unit/item
     * so downstream COGS deltas and remaining inventory value are calculated accurately.
     */
    protected function simulateWeightedAverageImpacts(
        StockReceipt $targetReceipt,
        StockReceiptItem $targetLot,
        float $newEffectiveQty,
        float $newUnitPrice,
        ?UnitItemStock $currentStock
    ): array {
        $movements = StockMovement::query()
            ->where('unit_id', $targetReceipt->unit_id)
            ->where('item_id', $targetLot->item_id)
            ->whereIn('movement_type', [MovementType::Receipt->value, MovementType::Issue->value])
            ->orderBy('movement_date')
            ->orderBy('id')
            ->get();

        $activeReceiptItems = StockReceiptItem::query()
            ->join('stock_receipts', 'stock_receipts.id', '=', 'stock_receipt_items.stock_receipt_id')
            ->where('stock_receipts.unit_id', $targetReceipt->unit_id)
            ->where('stock_receipts.status', ReceiptStatus::Active->value)
            ->where('stock_receipt_items.item_id', $targetLot->item_id)
            ->select('stock_receipt_items.*')
            ->get()
            ->keyBy('id');

        $activeIssueItems = StockIssueItem::query()
            ->join('stock_issues', 'stock_issues.id', '=', 'stock_issue_items.stock_issue_id')
            ->where('stock_issues.unit_id', $targetReceipt->unit_id)
            ->where('stock_issues.status', IssueStatus::Active->value)
            ->where('stock_issue_items.item_id', $targetLot->item_id)
            ->select('stock_issue_items.*')
            ->with(['issue:id,code,issue_date,costing_method', 'allocations:id,stock_issue_item_id,qty'])
            ->get()
            ->keyBy('stock_issue_id');

        $runningQty = 0.0;
        $runningValue = 0.0;
        $seenReceipts = [];
        $seenIssues = [];
        $impacts = [];
        $totalCogsDelta = 0.0;

        foreach ($movements as $movement) {
            if ($movement->movement_type === MovementType::Receipt) {
                $rItemId = (int) $movement->stock_receipt_item_id;
                if (isset($seenReceipts[$rItemId]) || ! $activeReceiptItems->has($rItemId)) {
                    continue;
                }
                $seenReceipts[$rItemId] = true;

                /** @var StockReceiptItem $rItem */
                $rItem = $activeReceiptItems->get($rItemId);
                $qty = $rItemId === $targetLot->id ? $newEffectiveQty : (float) $rItem->effective_qty;
                $price = $rItemId === $targetLot->id ? $newUnitPrice : (float) $rItem->effective_unit_price;

                $runningQty = round($runningQty + $qty, 3);
                $runningValue = round($runningValue + round($qty * $price, 2), 2);
            } elseif ($movement->movement_type === MovementType::Issue) {
                $issueId = (int) $movement->reference_id;
                if (isset($seenIssues[$issueId]) || ! $activeIssueItems->has($issueId)) {
                    continue;
                }
                $seenIssues[$issueId] = true;

                /** @var StockIssueItem $iItem */
                $iItem = $activeIssueItems->get($issueId);
                $issueQty = (float) $iItem->requested_qty;
                $oldEffectiveCogs = round((float) $iItem->total_amount + (float) $iItem->cogs_adjustment_amount, 2);
                $oldAvg = $issueQty > 0 ? round($oldEffectiveCogs / $issueQty, 4) : 0.0;

                if ($iItem->issue?->costing_method === CostingMethod::SpecificLot) {
                    $newCogs = $iItem->requested_receipt_item_id === $targetLot->id
                        ? round($issueQty * $newUnitPrice, 2)
                        : $oldEffectiveCogs;
                    $newAvg = $issueQty > 0 ? round($newCogs / $issueQty, 4) : $oldAvg;
                } else {
                    $newAvg = $runningQty > 0 ? round($runningValue / $runningQty, 4) : 0.0;
                    $newCogs = abs($issueQty - $runningQty) < 0.0005
                        ? $runningValue
                        : round($issueQty * $newAvg, 2);
                }

                $cogsDelta = round($newCogs - $oldEffectiveCogs, 2);

                $runningQty = max(0.0, round($runningQty - $issueQty, 3));
                $runningValue = max(0.0, round($runningValue - $newCogs, 2));

                if (abs($cogsDelta) >= 0.01) {
                    $totalCogsDelta = round($totalCogsDelta + $cogsDelta, 2);
                    $allocs = $iItem->allocations;

                    if ($allocs->isEmpty()) {
                        $impacts[] = [
                            'stock_receipt_item_id' => $targetLot->id,
                            'stock_issue_id' => $issueId,
                            'stock_issue_allocation_id' => null,
                            'issue_code' => $iItem->issue?->code,
                            'issue_date' => $iItem->issue?->issue_date?->format('d/m/Y'),
                            'affected_qty' => $issueQty,
                            'old_unit_cost' => $oldAvg,
                            'new_unit_cost' => $newAvg,
                            'cogs_delta' => $cogsDelta,
                        ];
                    } else {
                        $assigned = 0.0;
                        $count = $allocs->count();
                        foreach ($allocs->values() as $idx => $alloc) {
                            $allocQty = (float) $alloc->qty;
                            $partDelta = ($idx === $count - 1)
                                ? round($cogsDelta - $assigned, 2)
                                : round($cogsDelta * ($allocQty / max(0.001, $issueQty)), 2);
                            $assigned = round($assigned + $partDelta, 2);

                            $impacts[] = [
                                'stock_receipt_item_id' => $targetLot->id,
                                'stock_issue_id' => $issueId,
                                'stock_issue_allocation_id' => $alloc->id,
                                'issue_code' => $iItem->issue?->code,
                                'issue_date' => $iItem->issue?->issue_date?->format('d/m/Y'),
                                'affected_qty' => $allocQty,
                                'old_unit_cost' => $oldAvg,
                                'new_unit_cost' => $newAvg,
                                'cogs_delta' => $partDelta,
                            ];
                        }
                    }
                }
            }
        }

        $oldStockValue = round((float) ($currentStock?->total_value ?? 0), 2);
        $inventoryValueDelta = round($runningValue - $oldStockValue, 2);

        return [
            'inventory_value_delta' => $inventoryValueDelta,
            'cogs_value_delta' => $totalCogsDelta,
            'impacts' => $impacts,
        ];
    }

    /**
     * Apply COGS adjustment amounts across impacted issues using batched CASE updates.
     */
    protected function applyBatchedCogsAdjustments(array $issueDeltas, array $issueItemDeltas, array $allocationDeltas): void
    {
        foreach (array_chunk($allocationDeltas, 300, true) as $chunk) {
            $ids = array_keys($chunk);
            $cases = [];
            $bindings = [];
            foreach ($chunk as $id => $delta) {
                if (abs($delta) < 0.01) {
                    continue;
                }
                $cases[] = 'WHEN ? THEN cogs_adjustment_amount + ?';
                $bindings[] = $id;
                $bindings[] = $delta;
            }
            if (! empty($cases)) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $sql = 'UPDATE stock_issue_allocations SET cogs_adjustment_amount = CASE id '.implode(' ', $cases).' ELSE cogs_adjustment_amount END WHERE id IN ('.$placeholders.')';
                DB::update($sql, array_merge($bindings, $ids));
            }
        }

        foreach (array_chunk($issueDeltas, 300, true) as $chunk) {
            $ids = array_keys($chunk);
            $cases = [];
            $bindings = [];
            foreach ($chunk as $id => $delta) {
                if (abs($delta) < 0.01) {
                    continue;
                }
                $cases[] = 'WHEN ? THEN cogs_adjustment_amount + ?';
                $bindings[] = $id;
                $bindings[] = $delta;
            }
            if (! empty($cases)) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $sql = 'UPDATE stock_issues SET cogs_adjustment_amount = CASE id '.implode(' ', $cases).' ELSE cogs_adjustment_amount END WHERE id IN ('.$placeholders.')';
                DB::update($sql, array_merge($bindings, $ids));
            }
        }

        foreach (array_chunk($issueItemDeltas, 200) as $chunk) {
            foreach ($chunk as $entry) {
                if (abs($entry['delta']) < 0.01) {
                    continue;
                }

                StockIssueItem::query()
                    ->where('stock_issue_id', $entry['stock_issue_id'])
                    ->where('item_id', $entry['item_id'])
                    ->increment('cogs_adjustment_amount', $entry['delta']);
            }
        }
    }
}
