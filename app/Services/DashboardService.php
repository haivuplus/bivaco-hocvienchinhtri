<?php

namespace App\Services;

use App\Enums\AdjustmentStatus;
use App\Enums\DiscrepancyStatus;
use App\Enums\IssueReason;
use App\Enums\IssueStatus;
use App\Enums\ReceiptStatus;
use App\Models\InventoryDiscrepancy;
use App\Models\ReceiptAdjustment;
use App\Models\StockIssue;
use App\Models\StockReceipt;
use App\Models\Unit;
use App\Models\UnitItemStock;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class DashboardService
{
    public function getOverview(?User $user): array
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $totalInventoryValue = (float) UnitItemStock::query()
            ->forUserUnit($user)
            ->sum('total_value');

        $monthlyReceiptValue = (float) StockReceipt::query()
            ->forUserUnit($user)
            ->where('status', ReceiptStatus::Active->value)
            ->whereBetween('receipt_date', [$monthStart, $monthEnd])
            ->sum('subtotal_amount');

        $monthlyIssueValue = (float) StockIssue::query()
            ->forUserUnit($user)
            ->where('status', IssueStatus::Active->value)
            ->whereBetween('issue_date', [$monthStart, $monthEnd])
            ->selectRaw('COALESCE(SUM(total_cogs_amount + cogs_adjustment_amount), 0) as total')
            ->value('total');

        $activeUnitCount = Unit::query()
            ->accessibleBy($user)
            ->active()
            ->count();

        $unitBarsRaw = UnitItemStock::query()
            ->forUserUnit($user)
            ->join('units', 'units.id', '=', 'unit_item_stocks.unit_id')
            ->groupBy('units.id', 'units.name')
            ->select('units.id', 'units.name')
            ->selectRaw('COALESCE(SUM(unit_item_stocks.total_value), 0) as total_value')
            ->orderByDesc('total_value')
            ->limit(10)
            ->get();

        $maxUnitVal = max(1.0, (float) ($unitBarsRaw->max('total_value') ?? 1.0));
        $unitBars = $unitBarsRaw->map(fn ($row) => [
            'name' => $row->name,
            'total_value' => (float) $row->total_value,
            'percent' => min(100, max(3, (int) round(((float) $row->total_value / $maxUnitVal) * 100))),
        ]);

        $monthlyChart = $this->buildMonthlyTurnoverChart($user);
        $issueReasonChart = $this->buildIssueReasonChart($user);

        $recentReceipts = StockReceipt::query()
            ->forUserUnit($user)
            ->where('status', ReceiptStatus::Active->value)
            ->with(['unit:id,name', 'items.item:id,name'])
            ->orderByDesc('receipt_date')
            ->orderByDesc('id')
            ->limit(4)
            ->get()
            ->map(function (StockReceipt $receipt) {
                $firstItem = $receipt->items->first();
                $totalQty = $receipt->items->sum('effective_qty');

                return [
                    'type' => 'receipt',
                    'code' => $receipt->code,
                    'date' => $receipt->receipt_date,
                    'unit_name' => $receipt->unit?->name,
                    'item_name' => $firstItem?->item?->name.($receipt->items->count() > 1 ? ' (+'.($receipt->items->count() - 1).')' : ''),
                    'qty' => $totalQty,
                    'unit_price' => $firstItem?->effective_unit_price ?? 0,
                    'url' => route('receipts.show', $receipt),
                ];
            });

        $recentIssues = StockIssue::query()
            ->forUserUnit($user)
            ->where('status', IssueStatus::Active->value)
            ->with(['unit:id,name', 'items.item:id,name'])
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->limit(4)
            ->get()
            ->map(function (StockIssue $issue) {
                $firstItem = $issue->items->first();
                $totalQty = $issue->items->sum('requested_qty');

                return [
                    'type' => 'issue',
                    'code' => $issue->code,
                    'date' => $issue->issue_date,
                    'unit_name' => $issue->unit?->name,
                    'item_name' => $firstItem?->item?->name.($issue->items->count() > 1 ? ' (+'.($issue->items->count() - 1).')' : ''),
                    'qty' => $totalQty,
                    'unit_price' => $firstItem?->avg_unit_cost ?? 0,
                    'url' => route('issues.show', $issue),
                ];
            });

        /** @var Collection<int, array<string, mixed>> $recentTransactions */
        $recentTransactions = $recentReceipts
            ->concat($recentIssues)
            ->sortByDesc(fn ($row) => $row['date']?->format('Y-m-d') ?? '')
            ->take(6)
            ->values();

        $pendingAdjustmentCount = ReceiptAdjustment::query()
            ->forUserUnit($user)
            ->where('status', AdjustmentStatus::Pending->value)
            ->count();

        $pendingDiscrepancyCount = InventoryDiscrepancy::query()
            ->forUserUnit($user)
            ->where('status', DiscrepancyStatus::Pending->value)
            ->count();

        $belowMinCount = UnitItemStock::query()
            ->forUserUnit($user)
            ->join('items', 'items.id', '=', 'unit_item_stocks.item_id')
            ->whereColumn('unit_item_stocks.on_hand_qty', '<', 'items.min_stock')
            ->count();

        return [
            'total_inventory_value' => $totalInventoryValue,
            'monthly_receipt_value' => $monthlyReceiptValue,
            'monthly_issue_value' => $monthlyIssueValue,
            'active_unit_count' => $activeUnitCount,
            'unit_bars' => $unitBars,
            'monthly_chart' => $monthlyChart,
            'issue_reason_chart' => $issueReasonChart,
            'recent_transactions' => $recentTransactions,
            'pending_adjustment_count' => $pendingAdjustmentCount,
            'pending_discrepancy_count' => $pendingDiscrepancyCount,
            'below_min_count' => $belowMinCount,
        ];
    }

    /**
     * Build the 3-month receipt vs. issue value series from posted transactions.
     *
     * @return array<string, mixed>
     */
    protected function buildMonthlyTurnoverChart(?User $user): array
    {
        $windowStart = now()->subMonths(2)->startOfMonth()->toDateString();
        $windowEnd = now()->endOfMonth()->toDateString();

        $receiptByDay = StockReceipt::query()
            ->forUserUnit($user)
            ->where('status', ReceiptStatus::Active->value)
            ->whereBetween('receipt_date', [$windowStart, $windowEnd])
            ->groupBy('receipt_date')
            ->select('receipt_date')
            ->selectRaw('COALESCE(SUM(subtotal_amount), 0) as total')
            ->get();

        $issueByDay = StockIssue::query()
            ->forUserUnit($user)
            ->where('status', IssueStatus::Active->value)
            ->whereBetween('issue_date', [$windowStart, $windowEnd])
            ->groupBy('issue_date')
            ->select('issue_date')
            ->selectRaw('COALESCE(SUM(total_cogs_amount + cogs_adjustment_amount), 0) as total')
            ->get();

        $receiptByMonth = [];
        foreach ($receiptByDay as $row) {
            $ym = Carbon::parse($row->receipt_date)->format('Y-m');
            $receiptByMonth[$ym] = ($receiptByMonth[$ym] ?? 0.0) + (float) $row->total;
        }

        $issueByMonth = [];
        foreach ($issueByDay as $row) {
            $ym = Carbon::parse($row->issue_date)->format('Y-m');
            $issueByMonth[$ym] = ($issueByMonth[$ym] ?? 0.0) + (float) $row->total;
        }

        $labels = [];
        $receipts = [];
        $issues = [];

        for ($offset = 2; $offset >= 0; $offset--) {
            $monthDate = now()->subMonths($offset)->startOfMonth();
            $ym = $monthDate->format('Y-m');

            $labels[] = __('Month :month', ['month' => $monthDate->format('m')]);
            $receipts[] = round($receiptByMonth[$ym] ?? 0.0, 2);
            $issues[] = round($issueByMonth[$ym] ?? 0.0, 2);
        }

        return [
            'labels' => $labels,
            'receipts' => $receipts,
            'issues' => $issues,
        ];
    }

    /**
     * Build issue COGS structure by reason from real posted stock issues.
     *
     * @return array<string, mixed>
     */
    protected function buildIssueReasonChart(?User $user): array
    {
        $totalsByReason = StockIssue::query()
            ->forUserUnit($user)
            ->where('status', IssueStatus::Active->value)
            ->groupBy('reason')
            ->select('reason')
            ->selectRaw('COALESCE(SUM(total_cogs_amount + cogs_adjustment_amount), 0) as total')
            ->get()
            ->mapWithKeys(function ($row) {
                $key = $row->reason instanceof IssueReason ? $row->reason->value : (string) $row->reason;

                return [$key => (float) $row->total];
            });

        $buckets = [
            [
                'key' => 'internal_use',
                'label' => __('Internal usage'),
                'amount' => round((float) ($totalsByReason[IssueReason::InternalUse->value] ?? 0.0), 2),
                'color' => '#1d5bd6',
                'dot_class' => 'wh-donut-legend__dot--blue',
            ],
            [
                'key' => 'transfer_to_unit',
                'label' => __('Issued to unit'),
                'amount' => round((float) ($totalsByReason[IssueReason::TransferToUnit->value] ?? 0.0), 2),
                'color' => '#16a34a',
                'dot_class' => 'wh-donut-legend__dot--green',
            ],
            [
                'key' => 'sale_liquidation',
                'label' => __('Liquidation, sale'),
                'amount' => round(
                    (float) ($totalsByReason[IssueReason::Sale->value] ?? 0.0)
                    + (float) ($totalsByReason[IssueReason::Liquidation->value] ?? 0.0),
                    2
                ),
                'color' => '#d97706',
                'dot_class' => 'wh-donut-legend__dot--amber',
            ],
            [
                'key' => 'other',
                'label' => __('Other'),
                'amount' => round((float) ($totalsByReason[IssueReason::Other->value] ?? 0.0), 2),
                'color' => '#dc2626',
                'dot_class' => 'wh-donut-legend__dot--red',
            ],
        ];

        $grandTotal = array_sum(array_column($buckets, 'amount'));
        $hasData = $grandTotal > 0;

        foreach ($buckets as $index => $bucket) {
            $buckets[$index]['percent'] = $hasData
                ? (int) round(($bucket['amount'] / $grandTotal) * 100)
                : 0;
        }

        return [
            'has_data' => $hasData,
            'total_amount' => round($grandTotal, 2),
            'items' => $buckets,
        ];
    }
}
