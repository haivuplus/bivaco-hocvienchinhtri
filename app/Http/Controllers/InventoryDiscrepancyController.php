<?php

namespace App\Http\Controllers;

use App\Enums\DiscrepancyResolutionType;
use App\Http\Requests\Discrepancy\ResolveDiscrepancyRequest;
use App\Models\InventoryDiscrepancy;
use App\Services\DiscrepancyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryDiscrepancyController extends Controller
{
    public function __construct(
        private DiscrepancyService $discrepancyService,
    ) {}

    public function show(Request $request, InventoryDiscrepancy $discrepancy): View
    {
        if (! $request->user()->canAccessUnit($discrepancy->unit_id)) {
            abort(403);
        }

        $discrepancy->load([
            'adjustment.creator:id,name',
            'adjustment.approver:id,name',
            'adjustmentItem',
            'originalReceipt:id,code,receipt_date',
            'unit:id,code,name',
            'item:id,code,name,unit_of_measure',
            'resolver:id,name',
        ]);

        $resolutionTypes = DiscrepancyResolutionType::cases();

        return view('warehouse.discrepancies.show', compact('discrepancy', 'resolutionTypes'));
    }

    public function resolve(ResolveDiscrepancyRequest $request, InventoryDiscrepancy $discrepancy): RedirectResponse
    {
        $this->discrepancyService->resolve($discrepancy, $request->validated(), $request->user());

        return redirect()
            ->route('discrepancies.show', $discrepancy)
            ->with('success', __('Discrepancy :code resolved successfully.', ['code' => $discrepancy->code]));
    }
}
