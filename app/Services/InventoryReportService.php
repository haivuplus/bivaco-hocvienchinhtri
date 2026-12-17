<?php

namespace App\Services;

use App\Enums\IssueReason;
use App\Enums\IssueStatus;
use App\Enums\MovementType;
use App\Enums\ReceiptReason;
use App\Enums\ReceiptStatus;
use App\Models\Department;
use App\Models\Item;
use App\Models\ReceiptAdjustment;
use App\Models\StockIssue;
use App\Models\StockIssueAllocation;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use App\Models\StockReceiptItem;
use App\Models\Unit;
use App\Models\UnitGroup;
use App\Models\UnitItemStock;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class InventoryReportService
{
    public function paginateInventory(array $filters, ?User $user): LengthAwarePaginator
    {
        $minQty = normalize_numeric_input($filters['min_qty'] ?? null);
        $maxQty = normalize_numeric_input($filters['max_qty'] ?? null);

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
            ->when(is_numeric($minQty), fn ($query) => $query->where('unit_item_stocks.on_hand_qty', '>=', (float) $minQty))
            ->when(is_numeric($maxQty), fn ($query) => $query->where('unit_item_stocks.on_hand_qty', '<=', (float) $maxQty))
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

    /**
     * Build the 4 statutory warehouse reports (Bieu 09, So kho, The kho S12-DN, Tong hop tri gia).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildStatutoryReport(array $filters, ?User $user, bool $forExport = false): array
    {
        $allowedTabs = ['bieu09', 'so_kho', 'the_kho', 'tong_hop'];
        $requestedTab = (string) ($filters['tab'] ?? 'bieu09');
        $activeTab = in_array($requestedTab, $allowedTabs, true) ? $requestedTab : 'bieu09';

        $period = $this->resolveReportPeriod($filters);
        $fromDate = $period['from_date'];
        $toDate = $period['to_date'];

        $isUnitScoped = $user !== null && $user->unit_id !== null;
        $canViewAllUnits = ! $isUnitScoped && has_permission('reports.view_all');
        $scopedUnitId = $isUnitScoped ? $user->unit_id : null;

        $accessibleUnits = Unit::query()
            ->active()
            ->with(['department:id,name', 'group:id,name'])
            ->when($scopedUnitId !== null, fn ($q) => $q->where('id', $scopedUnitId))
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'department_id', 'unit_group_id', 'costing_method', 'manager_name']);

        $departments = $isUnitScoped
            ? collect()
            : Department::query()->active()->orderBy('id')->get(['id', 'name']);

        $departmentId = ! $isUnitScoped && is_numeric($filters['department_id'] ?? null)
            ? (int) $filters['department_id']
            : null;
        if ($departmentId !== null && ! $departments->contains('id', $departmentId)) {
            $departmentId = null;
        }

        $requestedUnitId = is_numeric($filters['unit_id'] ?? null) ? (int) $filters['unit_id'] : null;
        $selectedUnit = $scopedUnitId !== null
            ? $accessibleUnits->firstWhere('id', $scopedUnitId)
            : ($accessibleUnits->firstWhere('id', $requestedUnitId) ?? $accessibleUnits->first());

        $requestedItemId = is_numeric($filters['item_id'] ?? null) ? (int) $filters['item_id'] : null;
        $selectedItem = $this->resolveStockCardItem($selectedUnit, $requestedItemId);

        $bieu09 = null;
        $soKho = null;
        $theKho = null;
        $tongHop = null;

        if ($activeTab === 'bieu09') {
            $bieu09 = $this->buildTurnoverBieu09($accessibleUnits, $departments, $departmentId, $fromDate, $toDate, $isUnitScoped);
        } elseif ($activeTab === 'so_kho') {
            $soKho = $this->buildWarehouseBookData($selectedUnit, $fromDate, $toDate);
        } elseif ($activeTab === 'the_kho') {
            $theKho = $this->buildStockCardData($selectedUnit, $selectedItem, $fromDate, $toDate, $forExport ? 2000 : 500);
        } elseif ($activeTab === 'tong_hop') {
            $tongHop = $this->buildConsolidatedValueData($accessibleUnits, $departmentId, $fromDate, $toDate);
        }

        return [
            'active_tab' => $activeTab,
            'period' => $period,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'department_id' => $departmentId,
            'departments' => $departments,
            'accessible_units' => $accessibleUnits,
            'selected_unit' => $selectedUnit,
            'selected_item' => $selectedItem,
            'is_unit_scoped' => $isUnitScoped,
            'can_view_all_units' => $canViewAllUnits,
            'bieu09' => $bieu09,
            'so_kho' => $soKho,
            'the_kho' => $theKho,
            'tong_hop' => $tongHop,
        ];
    }

    /**
     * Resolve statutory reporting period dates and localized titles.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    protected function resolveReportPeriod(array $filters): array
    {
        $hasExplicitDates = ! empty($filters['from_date']) || ! empty($filters['to_date']);
        $periodType = (string) ($filters['period_type'] ?? ($hasExplicitDates ? 'custom' : 'quarter'));
        if (! in_array($periodType, ['quarter', 'month', 'year', 'custom'], true)) {
            $periodType = 'quarter';
        }

        $year = max(2000, min(2100, (int) ($filters['year'] ?? now()->year)));
        $quarter = max(1, min(4, (int) ($filters['quarter'] ?? now()->quarter)));
        $month = max(1, min(12, (int) ($filters['month'] ?? now()->month)));

        if ($periodType === 'month') {
            $from = Carbon::create($year, $month, 1)->startOfDay();
            $to = $from->copy()->endOfMonth();
            $periodLower = __('Month :month/:year', ['month' => $month, 'year' => $year]);
            $periodUpper = mb_strtoupper(__('Month :month Year :year', ['month' => $month, 'year' => $year]), 'UTF-8');
            $unitNoun = __('month_noun');
        } elseif ($periodType === 'year') {
            $from = Carbon::create($year, 1, 1)->startOfDay();
            $to = Carbon::create($year, 12, 31)->endOfDay();
            $periodLower = __('year :year', ['year' => $year]);
            $periodUpper = mb_strtoupper(__('Year :year', ['year' => $year]), 'UTF-8');
            $unitNoun = __('year_noun');
        } elseif ($periodType === 'custom') {
            try {
                $from = ! empty($filters['from_date'])
                    ? Carbon::parse((string) $filters['from_date'])->startOfDay()
                    : now()->startOfQuarter();
            } catch (\Throwable) {
                $from = now()->startOfQuarter();
            }

            try {
                $to = ! empty($filters['to_date'])
                    ? Carbon::parse((string) $filters['to_date'])->endOfDay()
                    : now()->endOfQuarter();
            } catch (\Throwable) {
                $to = now()->endOfQuarter();
            }

            if ($from->gt($to)) {
                [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
            }

            $periodLower = $from->format('d/m/Y').' – '.$to->format('d/m/Y');
            $periodUpper = mb_strtoupper(
                __('From :from to :to', ['from' => $from->format('d/m/Y'), 'to' => $to->format('d/m/Y')]),
                'UTF-8'
            );
            $unitNoun = __('period_noun');
        } else {
            $startMonth = ($quarter - 1) * 3 + 1;
            $from = Carbon::create($year, $startMonth, 1)->startOfDay();
            $to = $from->copy()->addMonths(2)->endOfMonth();
            $periodLower = __('Quarter :quarter/:year', ['quarter' => $quarter, 'year' => $year]);
            $periodUpper = mb_strtoupper(__('Quarter :quarter Year :year', ['quarter' => $quarter, 'year' => $year]), 'UTF-8');
            $unitNoun = __('quarter_noun');
        }

        $years = range(max(now()->year + 1, $year), min(now()->year - 5, $year));

        return [
            'period_type' => $periodType,
            'year' => $year,
            'quarter' => $quarter,
            'month' => $month,
            'years' => $years,
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
            'from_formatted' => $from->format('d/m/Y'),
            'to_formatted' => $to->format('d/m/Y'),
            'period_lower' => $periodLower,
            'period_upper' => $periodUpper,
            'period_noun' => $unitNoun,
            'end_date_sentence' => __('Day :day month :month year :year', [
                'day' => $to->format('d'),
                'month' => $to->format('m'),
                'year' => $to->format('Y'),
            ]),
        ];
    }

    /**
     * Aggregate warehouse-level receipt/issue/adjustment values reconciled across the period.
     *
     * @param  array<int, int>  $unitIds
     * @return Collection<int, array<string, float>>
     */
    protected function aggregateWarehouseTurnover(string $fromDate, string $toDate, array $unitIds): Collection
    {
        if (empty($unitIds)) {
            return collect();
        }

        $inTypes = [MovementType::Receipt->value, MovementType::ReceiptCancel->value];
        $outTypes = [MovementType::Issue->value, MovementType::IssueCancel->value];
        $adjTypes = [
            MovementType::AdjustmentQty->value,
            MovementType::AdjustmentValue->value,
            MovementType::DiscrepancyResolution->value,
        ];

        $inList = implode("','", $inTypes);
        $outList = implode("','", $outTypes);
        $adjList = implode("','", $adjTypes);

        $supAlloc = ReceiptReason::SuperiorAllocation->value;
        $selfPurchase = ReceiptReason::SelfPurchase->value;
        $internalUse = IssueReason::InternalUse->value;
        $transferToUnit = IssueReason::TransferToUnit->value;
        $saleLiquidation = implode("','", [IssueReason::Sale->value, IssueReason::Liquidation->value]);

        $rows = StockMovement::query()
            ->whereIn('stock_movements.unit_id', $unitIds)
            ->whereDate('stock_movements.movement_date', '<=', $toDate)
            ->leftJoin('stock_receipts', function ($join) {
                $join->on('stock_receipts.id', '=', 'stock_movements.reference_id')
                    ->where('stock_movements.reference_type', '=', StockReceipt::class);
            })
            ->leftJoin('stock_issues', function ($join) {
                $join->on('stock_issues.id', '=', 'stock_movements.reference_id')
                    ->where('stock_movements.reference_type', '=', StockIssue::class);
            })
            ->groupBy('stock_movements.unit_id')
            ->select(['stock_movements.unit_id'])
            ->selectRaw('SUM(CASE WHEN stock_movements.movement_date < ? THEN stock_movements.value_change ELSE 0 END) as opening', [$fromDate])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$inList}') AND stock_receipts.reason = ? THEN stock_movements.value_change ELSE 0 END) as in_superior", [$fromDate, $supAlloc])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$inList}') AND stock_receipts.reason = ? THEN stock_movements.value_change ELSE 0 END) as in_self_purchase", [$fromDate, $selfPurchase])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND ((stock_movements.movement_type IN ('{$inList}') AND (stock_receipts.reason IS NULL OR stock_receipts.reason NOT IN ('{$supAlloc}','{$selfPurchase}'))) OR stock_movements.movement_type IN ('{$adjList}')) THEN stock_movements.value_change ELSE 0 END) as in_other", [$fromDate])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$outList}') AND stock_issues.reason = ? THEN -stock_movements.value_change ELSE 0 END) as out_use", [$fromDate, $internalUse])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$outList}') AND stock_issues.reason = ? THEN -stock_movements.value_change ELSE 0 END) as out_transfer", [$fromDate, $transferToUnit])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$outList}') AND stock_issues.reason IN ('{$saleLiquidation}') THEN -stock_movements.value_change ELSE 0 END) as out_sale_liquidation", [$fromDate])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$outList}') AND (stock_issues.reason IS NULL OR stock_issues.reason NOT IN ('{$internalUse}','{$transferToUnit}','{$saleLiquidation}')) THEN -stock_movements.value_change ELSE 0 END) as out_other", [$fromDate])
            ->get();

        return $rows->mapWithKeys(function ($row) {
            $opening = round((float) $row->opening, 2);
            $inSup = round((float) $row->in_superior, 2);
            $inSelf = round((float) $row->in_self_purchase, 2);
            $inOther = round((float) $row->in_other, 2);
            $inTotal = round($inSup + $inSelf + $inOther, 2);

            $outUse = round((float) $row->out_use, 2);
            $outTrans = round((float) $row->out_transfer, 2);
            $outSale = round((float) $row->out_sale_liquidation, 2);
            $outOther = round((float) $row->out_other, 2);
            $outTotal = round($outUse + $outTrans + $outSale + $outOther, 2);

            return [(int) $row->unit_id => [
                'opening' => $opening,
                'in_superior' => $inSup,
                'in_self_purchase' => $inSelf,
                'in_other' => $inOther,
                'in_total' => $inTotal,
                'out_use' => $outUse,
                'out_transfer' => $outTrans,
                'out_sale_liquidation' => $outSale,
                'out_other' => $outOther,
                'out_total' => $outTotal,
                'closing' => round($opening + $inTotal - $outTotal, 2),
            ]];
        });
    }

    /**
     * Build Tab 1 dataset: Bao cao luan chuyen vat tu hang hoa (Bieu 09).
     *
     * @param  Collection<int, Unit>  $accessibleUnits
     * @param  Collection<int, Department>  $departments
     * @return array<string, mixed>
     */
    protected function buildTurnoverBieu09(
        Collection $accessibleUnits,
        Collection $departments,
        ?int $departmentId,
        string $fromDate,
        string $toDate,
        bool $isUnitScoped
    ): array {
        $units = $departmentId !== null
            ? $accessibleUnits->where('department_id', $departmentId)->values()
            : $accessibleUnits->values();

        $aggregates = $this->aggregateWarehouseTurnover($fromDate, $toDate, $units->pluck('id')->all());
        $zero = $this->zeroTurnoverBucket();

        $rows = $units->values()->map(function (Unit $unit, int $index) use ($aggregates, $zero) {
            $metrics = $aggregates->get($unit->id, $zero);

            return array_merge([
                'stt' => $index + 1,
                'unit_id' => $unit->id,
                'unit_code' => $unit->code,
                'unit_name' => $unit->name,
            ], $metrics);
        });

        $totals = $this->sumTurnoverBuckets($rows);

        $headerSubunit = __('ALL WAREHOUSES');
        if ($departmentId !== null) {
            $dept = $departments->firstWhere('id', $departmentId);
            if ($dept) {
                $headerSubunit = mb_strtoupper($dept->name, 'UTF-8');
            }
        } elseif ($isUnitScoped && $units->isNotEmpty()) {
            $firstUnit = $units->first();
            $headerSubunit = mb_strtoupper($firstUnit->department?->name ?? $firstUnit->name, 'UTF-8');
        }

        return [
            'header_subunit' => $headerSubunit,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * Build Tab 2 dataset: So kho (item-level in-out-stock ledger for a single warehouse).
     *
     * @return array<string, mixed>
     */
    protected function buildWarehouseBookData(?Unit $selectedUnit, string $fromDate, string $toDate): array
    {
        if (! $selectedUnit) {
            return [
                'rows' => collect(),
                'totals' => ['opening_value' => 0.0, 'in_value' => 0.0, 'out_value' => 0.0, 'closing_value' => 0.0],
                'closing_words' => money_in_words_vi(0),
            ];
        }

        $outList = implode("','", [MovementType::Issue->value, MovementType::IssueCancel->value]);

        $rawRows = StockMovement::query()
            ->join('items', 'items.id', '=', 'stock_movements.item_id')
            ->where('stock_movements.unit_id', $selectedUnit->id)
            ->whereDate('stock_movements.movement_date', '<=', $toDate)
            ->groupBy('stock_movements.item_id', 'items.code', 'items.name', 'items.unit_of_measure')
            ->select([
                'stock_movements.item_id',
                'items.code as item_code',
                'items.name as item_name',
                'items.unit_of_measure',
            ])
            ->selectRaw('SUM(CASE WHEN stock_movements.movement_date < ? THEN stock_movements.qty_change ELSE 0 END) as opening_qty', [$fromDate])
            ->selectRaw('SUM(CASE WHEN stock_movements.movement_date < ? THEN stock_movements.value_change ELSE 0 END) as opening_value', [$fromDate])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type NOT IN ('{$outList}') THEN stock_movements.qty_change ELSE 0 END) as in_qty", [$fromDate])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type NOT IN ('{$outList}') THEN stock_movements.value_change ELSE 0 END) as in_value", [$fromDate])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$outList}') THEN -stock_movements.qty_change ELSE 0 END) as out_qty", [$fromDate])
            ->selectRaw("SUM(CASE WHEN stock_movements.movement_date >= ? AND stock_movements.movement_type IN ('{$outList}') THEN -stock_movements.value_change ELSE 0 END) as out_value", [$fromDate])
            ->selectRaw('SUM(stock_movements.qty_change) as closing_qty')
            ->selectRaw('SUM(stock_movements.value_change) as closing_value')
            ->orderBy('items.code')
            ->get()
            ->filter(function ($row) {
                return abs((float) $row->opening_qty) >= 0.0005
                    || abs((float) $row->in_qty) >= 0.0005
                    || abs((float) $row->out_qty) >= 0.0005
                    || abs((float) $row->closing_qty) >= 0.0005
                    || abs((float) $row->opening_value) >= 0.01
                    || abs((float) $row->in_value) >= 0.01
                    || abs((float) $row->out_value) >= 0.01
                    || abs((float) $row->closing_value) >= 0.01;
            })
            ->values();

        $rows = $rawRows->map(function ($row, int $idx) {
            $openQty = round((float) $row->opening_qty, 3);
            $openVal = round((float) $row->opening_value, 2);
            $inQty = round((float) $row->in_qty, 3);
            $inVal = round((float) $row->in_value, 2);
            $outQty = round((float) $row->out_qty, 3);
            $outVal = round((float) $row->out_value, 2);
            $closeQty = round((float) $row->closing_qty, 3);
            $closeVal = round((float) $row->closing_value, 2);

            $unitPrice = 0.0;
            if ($closeQty > 0) {
                $unitPrice = round($closeVal / $closeQty, 0);
            } elseif ($inQty > 0) {
                $unitPrice = round($inVal / $inQty, 0);
            } elseif ($outQty > 0) {
                $unitPrice = round($outVal / $outQty, 0);
            } elseif ($openQty > 0) {
                $unitPrice = round($openVal / $openQty, 0);
            }

            return [
                'stt' => $idx + 1,
                'item_id' => (int) $row->item_id,
                'item_code' => $row->item_code,
                'item_name' => $row->item_name,
                'unit_of_measure' => $row->unit_of_measure,
                'unit_price' => $unitPrice,
                'opening_qty' => $openQty,
                'opening_value' => $openVal,
                'in_qty' => $inQty,
                'in_value' => $inVal,
                'out_qty' => $outQty,
                'out_value' => $outVal,
                'closing_qty' => $closeQty,
                'closing_value' => $closeVal,
            ];
        });

        $totals = [
            'opening_value' => round((float) $rows->sum('opening_value'), 2),
            'in_value' => round((float) $rows->sum('in_value'), 2),
            'out_value' => round((float) $rows->sum('out_value'), 2),
            'closing_value' => round((float) $rows->sum('closing_value'), 2),
        ];

        return [
            'rows' => $rows,
            'totals' => $totals,
            'closing_words' => money_in_words_vi($totals['closing_value']),
        ];
    }

    /**
     * Resolve default item for Stock Card (Thẻ kho) in the selected warehouse.
     */
    protected function resolveStockCardItem(?Unit $unit, ?int $requestedItemId): ?Item
    {
        if ($requestedItemId !== null) {
            $requested = Item::query()
                ->whereKey($requestedItemId)
                ->first(['id', 'code', 'name', 'unit_of_measure']);

            if ($requested) {
                return $requested;
            }
        }

        if ($unit) {
            $firstUnitItem = Item::query()
                ->join('stock_movements', 'stock_movements.item_id', '=', 'items.id')
                ->where('stock_movements.unit_id', $unit->id)
                ->orderBy('items.code')
                ->select('items.id', 'items.code', 'items.name', 'items.unit_of_measure')
                ->first();

            if ($firstUnitItem) {
                return $firstUnitItem;
            }
        }

        return Item::query()
            ->active()
            ->orderBy('code')
            ->first(['id', 'code', 'name', 'unit_of_measure']);
    }

    /**
     * Build Tab 3 dataset: The kho (Mau so S12-DN).
     *
     * @return array<string, mixed>
     */
    protected function buildStockCardData(?Unit $selectedUnit, ?Item $selectedItem, string $fromDate, string $toDate, int $limit): array
    {
        if (! $selectedUnit || ! $selectedItem) {
            return [
                'opening_qty' => 0.0,
                'rows' => collect(),
                'total_in' => 0.0,
                'total_out' => 0.0,
                'closing_qty' => 0.0,
            ];
        }

        $openingQty = round((float) StockMovement::query()
            ->where('unit_id', $selectedUnit->id)
            ->where('item_id', $selectedItem->id)
            ->whereDate('movement_date', '<', $fromDate)
            ->sum('qty_change'), 3);

        $movements = StockMovement::query()
            ->where('unit_id', $selectedUnit->id)
            ->where('item_id', $selectedItem->id)
            ->whereBetween('movement_date', [$fromDate, $toDate])
            ->whereRaw('ABS(qty_change) >= 0.0005')
            ->orderBy('movement_date')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $receiptIds = $movements->where('reference_type', StockReceipt::class)->pluck('reference_id')->unique()->values();
        $issueIds = $movements->where('reference_type', StockIssue::class)->pluck('reference_id')->unique()->values();
        $adjustmentIds = $movements->where('reference_type', ReceiptAdjustment::class)->pluck('reference_id')->unique()->values();

        $receipts = $receiptIds->isNotEmpty()
            ? StockReceipt::query()
                ->whereIn('id', $receiptIds)
                ->with('sourceIssue.unit:id,name')
                ->get(['id', 'code', 'reason', 'note', 'source_doc_no', 'source_issue_id'])
                ->keyBy('id')
            : collect();

        $issues = $issueIds->isNotEmpty()
            ? StockIssue::query()
                ->whereIn('id', $issueIds)
                ->with('destinationUnit:id,name')
                ->get(['id', 'code', 'reason', 'note', 'destination_unit_id', 'source_doc_no'])
                ->keyBy('id')
            : collect();

        $adjustments = $adjustmentIds->isNotEmpty()
            ? ReceiptAdjustment::query()
                ->whereIn('id', $adjustmentIds)
                ->get(['id', 'code', 'reason'])
                ->keyBy('id')
            : collect();

        $runningBalance = $openingQty;
        $totalIn = 0.0;
        $totalOut = 0.0;

        $rows = $movements->values()->map(function (StockMovement $movement, int $idx) use (
            &$runningBalance,
            &$totalIn,
            &$totalOut,
            $receipts,
            $issues,
            $adjustments
        ) {
            $isIssueSide = in_array($movement->movement_type, [MovementType::Issue, MovementType::IssueCancel], true);
            $qtyChange = round((float) $movement->qty_change, 3);
            $runningBalance = round($runningBalance + $qtyChange, 3);

            $inQty = null;
            $outQty = null;
            $receiptCode = '';
            $issueCode = '';

            if ($isIssueSide) {
                $outQty = round(-$qtyChange, 3);
                $totalOut = round($totalOut + $outQty, 3);
                $issueCode = $movement->reference_code;
            } else {
                $inQty = $qtyChange;
                $totalIn = round($totalIn + $inQty, 3);
                $receiptCode = $movement->reference_code;
            }

            $description = $this->formatStockCardDescription($movement, $receipts, $issues, $adjustments);
            $dateText = $movement->movement_date?->format('d/m/Y') ?? '';

            return [
                'stt' => $idx + 1,
                'doc_date' => $dateText,
                'receipt_code' => $receiptCode,
                'issue_code' => $issueCode,
                'description' => $description,
                'movement_date' => $dateText,
                'in_qty' => $inQty,
                'out_qty' => $outQty,
                'balance_qty' => $runningBalance,
            ];
        });

        return [
            'opening_qty' => $openingQty,
            'rows' => $rows,
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'closing_qty' => $runningBalance,
        ];
    }

    /**
     * Format clean voucher description for Thẻ kho (Mẫu số S12-DN).
     */
    protected function formatStockCardDescription(
        StockMovement $movement,
        Collection $receipts,
        Collection $issues,
        Collection $adjustments
    ): string {
        if ($movement->reference_type === StockReceipt::class) {
            /** @var StockReceipt|null $receipt */
            $receipt = $receipts->get($movement->reference_id);
            if ($movement->movement_type === MovementType::ReceiptCancel) {
                return __('Cancelled receipt :code', ['code' => $movement->reference_code]);
            }

            if ($receipt) {
                $parts = [$receipt->reason->label()];
                if ($receipt->sourceIssue?->unit) {
                    $parts[] = __('Received from :unit (:code)', [
                        'unit' => $receipt->sourceIssue->unit->name,
                        'code' => $receipt->sourceIssue->code,
                    ]);
                } elseif (! empty($receipt->note)) {
                    $parts[] = $receipt->note;
                } elseif (! empty($receipt->source_doc_no)) {
                    $parts[] = $receipt->source_doc_no;
                }

                return implode(' – ', array_filter($parts));
            }
        }

        if ($movement->reference_type === StockIssue::class) {
            /** @var StockIssue|null $issue */
            $issue = $issues->get($movement->reference_id);
            if ($movement->movement_type === MovementType::IssueCancel) {
                return __('Cancelled issue :code', ['code' => $movement->reference_code]);
            }

            if ($issue) {
                $parts = [$issue->reason->label()];
                if (! empty($issue->note)) {
                    $parts[] = $issue->note;
                } elseif ($issue->destinationUnit) {
                    $parts[] = $issue->destinationUnit->name;
                } elseif (! empty($issue->source_doc_no)) {
                    $parts[] = $issue->source_doc_no;
                }

                return implode(' – ', array_filter($parts));
            }
        }

        if ($movement->reference_type === ReceiptAdjustment::class) {
            /** @var ReceiptAdjustment|null $adj */
            $adj = $adjustments->get($movement->reference_id);

            return $adj
                ? __('Receipt adjustment').' ('.$adj->code.')'.($adj->reason ? ' – '.$adj->reason : '')
                : __('Receipt adjustment');
        }

        return $movement->movement_type->label();
    }

    /**
     * Build Tab 4 dataset: Tong hop tri gia vat tu hang hoa luan chuyen qua kho.
     *
     * @param  Collection<int, Unit>  $accessibleUnits
     * @return array<string, mixed>
     */
    protected function buildConsolidatedValueData(
        Collection $accessibleUnits,
        ?int $departmentId,
        string $fromDate,
        string $toDate
    ): array {
        $units = $departmentId !== null
            ? $accessibleUnits->where('department_id', $departmentId)->values()
            : $accessibleUnits->values();

        $aggregates = $this->aggregateWarehouseTurnover($fromDate, $toDate, $units->pluck('id')->all());
        $zero = $this->zeroTurnoverBucket();

        $groups = UnitGroup::query()->orderBy('id')->get(['id', 'name']);
        $groupSections = [];

        foreach ($groups as $gIndex => $group) {
            $groupUnits = $units->where('unit_group_id', $group->id)->values();
            if ($groupUnits->isEmpty()) {
                continue;
            }

            $childRows = $groupUnits->map(function (Unit $unit, int $uIndex) use ($aggregates, $zero) {
                $letter = chr(97 + ($uIndex % 26));
                $metrics = $aggregates->get($unit->id, $zero);

                return array_merge([
                    'label' => $letter.'. '.$unit->name,
                    'unit_id' => $unit->id,
                ], $metrics);
            });

            $groupSections[] = [
                'label' => (count($groupSections) + 1).'. '.$group->name,
                'totals' => $this->sumTurnoverBuckets($childRows),
                'children' => $childRows,
            ];
        }

        $ungroupedUnits = $units->whereNull('unit_group_id')->values();
        if ($ungroupedUnits->isNotEmpty()) {
            $childRows = $ungroupedUnits->map(function (Unit $unit, int $uIndex) use ($aggregates, $zero) {
                $letter = chr(97 + ($uIndex % 26));
                $metrics = $aggregates->get($unit->id, $zero);

                return array_merge([
                    'label' => $letter.'. '.$unit->name,
                    'unit_id' => $unit->id,
                ], $metrics);
            });

            $groupSections[] = [
                'label' => (count($groupSections) + 1).'. '.__('Other'),
                'totals' => $this->sumTurnoverBuckets($childRows),
                'children' => $childRows,
            ];
        }

        $sectionTotals = $this->sumTurnoverBuckets(collect($groupSections)->pluck('totals'));

        return [
            'groups' => $groupSections,
            'self_totals' => $sectionTotals,
            'grand_totals' => $sectionTotals,
        ];
    }

    /**
     * @return array<string, float>
     */
    protected function zeroTurnoverBucket(): array
    {
        return [
            'opening' => 0.0,
            'in_superior' => 0.0,
            'in_self_purchase' => 0.0,
            'in_other' => 0.0,
            'in_total' => 0.0,
            'out_use' => 0.0,
            'out_transfer' => 0.0,
            'out_sale_liquidation' => 0.0,
            'out_other' => 0.0,
            'out_total' => 0.0,
            'closing' => 0.0,
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, float>
     */
    protected function sumTurnoverBuckets(Collection $rows): array
    {
        $sums = $this->zeroTurnoverBucket();
        foreach ($rows as $row) {
            foreach (array_keys($sums) as $key) {
                $sums[$key] = round($sums[$key] + (float) ($row[$key] ?? 0), 2);
            }
        }

        return $sums;
    }
}
