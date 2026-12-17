<?php

namespace App\Http\Controllers;

use App\Services\InventoryReportService;
use App\Services\ReportExcelService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private InventoryReportService $reportService,
        private ReportExcelService $excelService,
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

    public function exportCsv(Request $request): StreamedResponse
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

        return $this->excelService->download($report);
    }
}
