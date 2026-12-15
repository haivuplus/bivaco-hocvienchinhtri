<?php

namespace App\Http\Controllers;

use App\Services\InventoryReportService;
use App\Services\LookupService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private InventoryReportService $reportService,
        private LookupService $lookupService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $canViewAllUnits = has_permission('reports.view_all') && can_access_all_units();

        $filters = $request->only(['from_date', 'to_date', 'unit_id', 'item_id', 'search']);
        if (! $canViewAllUnits && $user->unit_id !== null) {
            $filters['unit_id'] = $user->unit_id;
        }

        $report = $this->reportService->buildReports($filters, $user);
        $units = $this->lookupService->selectedUnits($user, $filters['unit_id'] ?? null);
        $items = $this->lookupService->selectedItems(! empty($filters['item_id']) ? [$filters['item_id']] : []);

        return view('warehouse.reports.index', compact('report', 'filters', 'units', 'items', 'canViewAllUnits'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $canViewAllUnits = has_permission('reports.view_all') && can_access_all_units();

        $filters = $request->only(['from_date', 'to_date', 'unit_id', 'item_id', 'search']);
        if (! $canViewAllUnits && $user->unit_id !== null) {
            $filters['unit_id'] = $user->unit_id;
        }

        $report = $this->reportService->buildReports($filters, $user);
        $filename = 'warehouse-in-out-stock-'.$report['from_date'].'-to-'.$report['to_date'].'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                __('Unit'),
                __('Item'),
                __('UOM'),
                __('Opening Qty'),
                __('Receipt Qty'),
                __('Issue Qty'),
                __('Adjustment Qty'),
                __('Closing Qty'),
                __('Closing Value'),
            ]);

            foreach ($report['in_out_rows'] as $row) {
                fputcsv($out, [
                    $row->unit_name,
                    $row->item_name,
                    $row->unit_of_measure,
                    (float) $row->opening_qty,
                    (float) $row->in_qty,
                    (float) $row->out_qty,
                    (float) $row->adj_qty,
                    (float) $row->closing_qty,
                    (float) $row->closing_value,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
