<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private DashboardService $dashboardService,
    ) {}

    public function index(Request $request): View
    {
        $overview = $this->dashboardService->getOverview($request->user());

        return view('warehouse.dashboard.index', compact('overview'));
    }
}
