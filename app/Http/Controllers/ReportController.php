<?php

namespace App\Http\Controllers;

use App\Services\InventoryReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private InventoryReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only([
            'tab',
            'period_type',
            'year',
            'quarter',
            'month',
            'from_date',
            'to_date',
            'department_id',
            'unit_id',
            'item_id',
        ]);

        $report = $this->reportService->buildStatutoryReport($filters, $user);

        return view('warehouse.reports.index', compact('report', 'filters'));
    }

    public function exportCsv(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->only([
            'tab',
            'period_type',
            'year',
            'quarter',
            'month',
            'from_date',
            'to_date',
            'department_id',
            'unit_id',
            'item_id',
        ]);

        $report = $this->reportService->buildStatutoryReport($filters, $user, true);

        $prefix = match ($report['active_tab']) {
            'so_kho' => 'so-kho',
            'the_kho' => 'the-kho-s12-dn',
            'tong_hop' => 'tong-hop-tri-gia-luan-chuyen',
            default => 'bao-cao-luan-chuyen-bieu-09',
        };
        $filename = "{$prefix}-{$report['from_date']}-to-{$report['to_date']}.xls";

        $html = view('warehouse.reports.export-excel', compact('report'))->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
