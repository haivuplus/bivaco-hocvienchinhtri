<?php

namespace App\Services;

use App\Enums\IssueStatus;
use App\Enums\MovementType;
use App\Enums\ReceiptStatus;
use App\Models\StockIssueAllocation;
use App\Models\StockMovement;
use App\Models\StockReceiptItem;
use App\Models\Unit;
use App\Models\UnitItemStock;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class InventoryReportService
{
    public function paginateInventory(array $filters, ?User $user): LengthAwarePaginator
    {
        return UnitItemStock::query()
            ->forUserUnit($user)
            ->join('units', 'units.id', '=', 'unit_item_stocks.unit_id')
            ->join('items', 'items.id', '=', 'unit_item_stocks.item_id')
            ->select('unit_item_stocks.*')
            ->with(['unit:id,code,name,costing_method', 'item:id,code,name,unit_of_measure,min_stock'])
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('items.name', 'like', "%{$search}%")
                        ->orWhere('items.code', 'like', "%{$search}%")
                        ->orWhere('units.name', 'like', "%{$search}%");
                });
            })
            ->when($filters['unit_id'] ?? null, fn ($query, $unitId) => $query->where('unit_item_stocks.unit_id', $unitId))
            ->when($filters['item_id'] ?? null, fn ($query, $itemId) => $query->where('unit_item_stocks.item_id', $itemId))
            ->when($filters['stock_status'] ?? null, function ($query, string $status) {
                if ($status === 'below_min') {
                    $query->whereColumn('unit_item_stocks.on_hand_qty', '<', 'items.min_stock');
                } elseif ($status === 'normal') {
                    $query->whereColumn('unit_item_stocks.on_hand_qty', '>=', 'items.min_stock');
                }
            })
            ->when(isset($filters['min_qty']) && $filters['min_qty'] !== '' && $filters['min_qty'] !== null, fn ($query) => $query->where('unit_item_stocks.on_hand_qty', '>=', (float) $filters['min_qty']))
            ->when(isset($filters['max_qty']) && $filters['max_qty'] !== '' && $filters['max_qty'] !== null, fn ($query) => $query->where('unit_item_stocks.on_hand_qty', '<=', (float) $filters['max_qty']))
            ->orderBy('units.code')
            ->orderBy('items.code')
            ->paginate(20)
            ->withQueryString();
    }

    public function getUnitItemLots(int $unitId, int $itemId): Collection
    {
        return StockReceiptItem::query()
            ->join('stock_receipts', 'stock_receipts.id', '=', 'stock_receipt_items.stock_receipt_id')
            ->where('stock_receipts.unit_id', $unitId)
            ->where('stock_receipts.status', ReceiptStatus::Active->value)
            ->where('stock_receipt_items.item_id', $itemId)
            ->where('stock_receipt_items.remaining_qty', '>', 0)
            ->select('stock_receipt_items.*')
            ->with('receipt:id,code,receipt_date,source_doc_no')
            ->orderBy('stock_receipts.receipt_date')
            ->orderBy('stock_receipts.id')
            ->get();
    }

    public function getUnitItemMovements(int $unitId, int $itemId): Collection
    {
        return StockMovement::query()
            ->where('unit_id', $unitId)
            ->where('item_id', $itemId)
            ->with('actor:id,name')
            ->orderByDesc('movement_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get();
    }

    /**
     * Build all 4 report datasets cleanly with bounded aggregated queries.
     */
    public function buildReports(array $filters, ?User $user): array
    {
        $fromDate = $filters['from_date'] ?? now()->startOfMonth()->toDateString();
        $toDate = $filters['to_date'] ?? now()->toDateString();
        $scopedUnitId = ($user && $user->unit_id !== null) ? $user->unit_id : ($filters['unit_id'] ?? null);
        $itemId = $filters['item_id'] ?? null;
        $search = $filters['search'] ?? null;

        // 1. In-Out-Stock Summary per (unit, item)
        $inTypes = [MovementType::Receipt->value, MovementType::ReceiptCancel->value];
        $outTypes = [MovementType::Issue->value, MovementType::IssueCancel->value];
        $adjTypes = [MovementType::AdjustmentQty->value, MovementType::AdjustmentValue->value];

        $inList = implode("','", $inTypes);
        $outList = implode("','", $outTypes);
        $adjList = implode("','", $adjTypes);

        $inOutRows = StockMovement::query()
            ->join('units', 'units.id', '=', 'stock_movements.unit_id')
            ->join('items', 'items.id', '=', 'stock_movements.item_id')
            ->when($scopedUnitId, fn ($q) => $q->where('stock_movements.unit_id', $scopedUnitId))
            ->when($itemId, fn ($q) => $q->where('stock_movements.item_id', $itemId))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('items.name', 'like', "%{$search}%")
                        ->orWhere('items.code', 'like', "%{$search}%")
                        ->orWhere('units.name', 'like', "%{$search}%");
                });
            })
            ->whereDate('stock_movements.movement_date', '<=', $toDate)
            ->groupBy('stock_movements.unit_id', 'stock_movements.item_id', 'units.code', 'units.name', 'items.code', 'items.name', 'items.unit_of_measure')
            ->select([
                'stock_movements.unit_id',
                'stock_movements.item_id',
                'units.code as unit_code',
                'units.name as unit_name',
                'items.code as item_code',
                'items.name as item_name',
                'items.unit_of_measure',
            ])
            ->selectRaw('SUM(CASE WHEN stock_movements.movement_date < ? THEN stock_movements.qty_change ELSE 0 END) as opening_qty', [$fromDate])
            ->selectRaw('SUM(CASE WHEN stock_movements.movement_date < ? THEN stock_movements.value_change ELSE 0 END) as opening_value', [$fromDate])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$inList}') THEN stock_movements.qty_change ELSE 0 END) as in_qty", [$fromDate])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$inList}') THEN stock_movements.value_change ELSE 0 END) as in_value", [$fromDate])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$outList}') THEN -stock_movements.qty_change ELSE 0 END) as out_qty", [$fromDate])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$outList}') THEN -stock_movements.value_change ELSE 0 END) as out_value", [$fromDate])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$adjList}') THEN stock_movements.qty_change ELSE 0 END) as adj_qty", [$fromDate])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$adjList}') THEN stock_movements.value_change ELSE 0 END) as adj_value", [$fromDate])
            ->selectRaw('SUM(stock_movements.qty_change) as closing_qty')
            ->selectRaw('SUM(stock_movements.value_change) as closing_value')
            ->orderBy('units.code')
            ->orderBy('items.code')
            ->get();

        // 2. Receipt report rows
        $receiptItems = StockReceiptItem::query()
            ->join('stock_receipts', 'stock_receipts.id', '=', 'stock_receipt_items.stock_receipt_id')
            ->join('units', 'units.id', '=', 'stock_receipts.unit_id')
            ->join('items', 'items.id', '=', 'stock_receipt_items.item_id')
            ->where('stock_receipts.status', ReceiptStatus::Active->value)
            ->when($scopedUnitId, fn ($q) => $q->where('stock_receipts.unit_id', $scopedUnitId))
            ->when($itemId, fn ($q) => $q->where('stock_receipt_items.item_id', $itemId))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('stock_receipts.code', 'like', "%{$search}%")
                        ->orWhere('stock_receipts.source_doc_no', 'like', "%{$search}%")
                        ->orWhere('items.name', 'like', "%{$search}%");
                });
            })
            ->whereBetween('stock_receipts.receipt_date', [$fromDate, $toDate])
            ->select([
                'stock_receipt_items.*',
                'stock_receipts.code as receipt_code',
                'stock_receipts.receipt_date',
                'stock_receipts.reason as receipt_reason',
                'units.name as unit_name',
                'items.name as item_name',
                'items.unit_of_measure',
            ])
            ->orderByDesc('stock_receipts.receipt_date')
            ->orderByDesc('stock_receipts.id')
            ->limit(250)
            ->get();

        // 3. Issue report rows (allocations expanded so multi-lot FIFO shows 2+ lines!)
        $issueAllocations = StockIssueAllocation::query()
            ->join('stock_issues', 'stock_issues.id', '=', 'stock_issue_allocations.stock_issue_id')
            ->join('units', 'units.id', '=', 'stock_issues.unit_id')
            ->join('items', 'items.id', '=', 'stock_issue_allocations.item_id')
            ->leftJoin('stock_receipt_items', 'stock_receipt_items.id', '=', 'stock_issue_allocations.stock_receipt_item_id')
            ->leftJoin('stock_receipts', 'stock_receipts.id', '=', 'stock_receipt_items.stock_receipt_id')
            ->where('stock_issues.status', IssueStatus::Active->value)
            ->when($scopedUnitId, fn ($q) => $q->where('stock_issues.unit_id', $scopedUnitId))
            ->when($itemId, fn ($q) => $q->where('stock_issue_allocations.item_id', $itemId))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('stock_issues.code', 'like', "%{$search}%")
                        ->orWhere('stock_issues.source_doc_no', 'like', "%{$search}%")
                        ->orWhere('items.name', 'like', "%{$search}%");
                });
            })
            ->whereBetween('stock_issues.issue_date', [$fromDate, $toDate])
            ->select([
                'stock_issue_allocations.*',
                'stock_issues.code as issue_code',
                'stock_issues.issue_date',
                'stock_issues.reason as issue_reason',
                'units.name as unit_name',
                'items.name as item_name',
                'items.unit_of_measure',
                'stock_receipts.code as lot_receipt_code',
            ])
            ->orderByDesc('stock_issues.issue_date')
            ->orderByDesc('stock_issues.id')
            ->orderBy('stock_issue_allocations.id')
            ->limit(350)
            ->get();

        // 4. Unit consolidation summary
        $unitSummaries = $inOutRows
            ->groupBy('unit_id')
            ->map(function (Collection $rows) {
                $first = $rows->first();

                return [
                    'unit_id' => $first->unit_id,
                    'unit_code' => $first->unit_code,
                    'unit_name' => $first->unit_name,
                    'opening_value' => round((float) $rows->sum('opening_value'), 2),
                    'in_value' => round((float) $rows->sum('in_value'), 2),
                    'out_value' => round((float) $rows->sum('out_value'), 2),
                    'adj_value' => round((float) $rows->sum('adj_value'), 2),
                    'closing_value' => round((float) $rows->sum('closing_value'), 2),
                ];
            })
            ->values();

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'in_out_rows' => $inOutRows,
            'receipt_items' => $receiptItems,
            'issue_allocations' => $issueAllocations,
            'unit_summaries' => $unitSummaries,
        ];
    }
}
