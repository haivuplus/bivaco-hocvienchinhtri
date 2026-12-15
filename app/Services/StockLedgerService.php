<?php

namespace App\Services;

use App\Enums\CostingMethod;
use App\Enums\MovementType;
use App\Enums\ReceiptStatus;
use App\Models\StockMovement;
use App\Models\StockReceiptItem;
use App\Models\Unit;
use App\Models\UnitItemStock;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;

class StockLedgerService
{
    /**
     * Lock (and create if absent) the UnitItemStock row inside an active DB transaction.
     */
    public function lockOrCreateStock(int $unitId, int $itemId): UnitItemStock
    {
        $stock = UnitItemStock::query()
            ->where('unit_id', $unitId)
            ->where('item_id', $itemId)
            ->lockForUpdate()
            ->first();

        if ($stock) {
            return $stock;
        }

        try {
            UnitItemStock::query()->create([
                'unit_id' => $unitId,
                'item_id' => $itemId,
                'on_hand_qty' => 0,
                'total_value' => 0,
                'avg_unit_cost' => 0,
            ]);
        } catch (QueryException $e) {
            // Concurrent creation occurred; lock the winner row below.
        }

        return UnitItemStock::query()
            ->where('unit_id', $unitId)
            ->where('item_id', $itemId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Apply a quantity and value delta to a locked UnitItemStock row.
     */
    public function applyStockDelta(UnitItemStock $stock, float $qtyDelta, float $valueDelta, bool $clampZero = false): UnitItemStock
    {
        $newQty = round((float) $stock->on_hand_qty + $qtyDelta, 3);
        $newValue = round((float) $stock->total_value + $valueDelta, 2);

        if ($newQty < -0.0005) {
            throw ValidationException::withMessages([
                'stock' => __('Insufficient stock balance for this operation.'),
            ]);
        }

        if ($newQty <= 0.0005) {
            $newQty = 0.0;
            $newValue = 0.0;
        } elseif ($clampZero && $newValue < 0) {
            $newValue = 0.0;
        }

        $avgUnitCost = $newQty > 0 ? round($newValue / $newQty, 4) : 0.0;

        $stock->update([
            'on_hand_qty' => $newQty,
            'total_value' => $newValue,
            'avg_unit_cost' => $avgUnitCost,
            'last_movement_at' => now(),
        ]);

        return $stock->refresh();
    }

    /**
     * Re-synchronize a FIFO unit's UnitItemStock valuation directly from active receipt lots.
     */
    public function syncFromActiveLots(UnitItemStock $stock, Unit $unit): UnitItemStock
    {
        if ($unit->costing_method !== CostingMethod::Fifo) {
            return $stock;
        }

        $totals = StockReceiptItem::query()
            ->join('stock_receipts', 'stock_receipts.id', '=', 'stock_receipt_items.stock_receipt_id')
            ->where('stock_receipts.unit_id', $stock->unit_id)
            ->where('stock_receipts.status', ReceiptStatus::Active->value)
            ->where('stock_receipt_items.item_id', $stock->item_id)
            ->selectRaw('COALESCE(SUM(stock_receipt_items.remaining_qty), 0) as total_qty')
            ->selectRaw('COALESCE(SUM(stock_receipt_items.remaining_qty * stock_receipt_items.effective_unit_price), 0) as total_val')
            ->first();

        $qty = round((float) ($totals->total_qty ?? 0), 3);
        $val = round((float) ($totals->total_val ?? 0), 2);
        $avg = $qty > 0 ? round($val / $qty, 4) : 0.0;

        $stock->update([
            'on_hand_qty' => $qty,
            'total_value' => $val,
            'avg_unit_cost' => $avg,
            'last_movement_at' => now(),
        ]);

        return $stock->refresh();
    }

    /**
     * Record an immutable movement entry in stock_movements.
     */
    public function recordMovement(
        int $unitId,
        int $itemId,
        string $movementDate,
        MovementType $movementType,
        string $referenceType,
        int $referenceId,
        string $referenceCode,
        ?int $receiptItemId,
        float $qtyChange,
        float $unitCost,
        float $valueChange,
        UnitItemStock $stockAfter,
        int $actorId
    ): StockMovement {
        return StockMovement::query()->create([
            'unit_id' => $unitId,
            'item_id' => $itemId,
            'movement_date' => $movementDate,
            'movement_type' => $movementType,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'reference_code' => $referenceCode,
            'stock_receipt_item_id' => $receiptItemId,
            'qty_change' => round($qtyChange, 3),
            'unit_cost' => round($unitCost, 4),
            'value_change' => round($valueChange, 2),
            'balance_qty_after' => $stockAfter->on_hand_qty,
            'balance_value_after' => $stockAfter->total_value,
            'created_by' => $actorId,
            'created_at' => now(),
        ]);
    }
}
