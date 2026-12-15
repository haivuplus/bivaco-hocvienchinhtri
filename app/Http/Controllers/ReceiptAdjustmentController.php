<?php

namespace App\Http\Controllers;

use App\Enums\AdjustmentStatus;
use App\Enums\DiscrepancyStatus;
use App\Http\Requests\Adjustment\PreviewAdjustmentRequest;
use App\Http\Requests\Adjustment\ReviewAdjustmentRequest;
use App\Http\Requests\Adjustment\StoreAdjustmentRequest;
use App\Models\ReceiptAdjustment;
use App\Models\StockReceipt;
use App\Services\DiscrepancyService;
use App\Services\LookupService;
use App\Services\ReceiptAdjustmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReceiptAdjustmentController extends Controller
{
    public function __construct(
        private ReceiptAdjustmentService $adjustmentService,
        private DiscrepancyService $discrepancyService,
        private LookupService $lookupService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only(['search', 'status', 'discrepancy_status', 'unit_id']);

        $adjustments = $this->adjustmentService->paginateAdjustments($filters, $user);
        $discrepancies = $this->discrepancyService->paginate($filters, $user);
        $units = $this->lookupService->selectedUnits($user, $filters['unit_id'] ?? null);
        $adjustmentStatuses = AdjustmentStatus::cases();
        $discrepancyStatuses = DiscrepancyStatus::cases();

        return view('warehouse.adjustments.index', compact(
            'adjustments',
            'discrepancies',
            'filters',
            'units',
            'adjustmentStatuses',
            'discrepancyStatuses'
        ));
    }

    public function create(Request $request, StockReceipt $receipt): View
    {
        if (! $request->user()->canAccessUnit($receipt->unit_id)) {
            abort(403);
        }

        $receipt->load([
            'unit:id,code,name,costing_method',
            'items.item:id,code,name,unit_of_measure',
        ]);

        return view('warehouse.adjustments.create', compact('receipt'));
    }

    public function preview(PreviewAdjustmentRequest $request, StockReceipt $receipt): JsonResponse
    {
        if (! $request->user()->canAccessUnit($receipt->unit_id)) {
            return response()->json([
                'error' => true,
                'message' => __('You do not have access to this unit.'),
            ], 403);
        }

        $simulation = $this->adjustmentService->simulate($receipt, $request->validated('items'));

        return response()->json([
            'error' => false,
            'data' => $simulation,
        ]);
    }

    public function store(StoreAdjustmentRequest $request, StockReceipt $receipt): RedirectResponse
    {
        $adjustment = $this->adjustmentService->createRequest($receipt, $request->validated(), $request->user());

        return redirect()
            ->route('adjustments.show', $adjustment)
            ->with('success', __('Adjustment request :code created and awaiting approval.', ['code' => $adjustment->code]));
    }

    public function show(Request $request, ReceiptAdjustment $adjustment): View
    {
        if (! $request->user()->canAccessUnit($adjustment->unit_id)) {
            abort(403);
        }

        $adjustment->load([
            'originalReceipt:id,code,receipt_date,source_doc_no',
            'unit:id,code,name,costing_method',
            'creator:id,name',
            'approver:id,name',
            'items.item:id,code,name,unit_of_measure',
            'discrepancies.item:id,code,name,unit_of_measure',
        ]);

        $impacts = $adjustment->issueImpacts()
            ->with(['issue:id,code,issue_date,reason', 'adjustmentItem.item:id,code,name'])
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('warehouse.adjustments.show', compact('adjustment', 'impacts'));
    }

    public function approve(ReviewAdjustmentRequest $request, ReceiptAdjustment $adjustment): RedirectResponse
    {
        $this->adjustmentService->approve($adjustment, $request->validated('approval_note'), $request->user());

        return redirect()
            ->route('adjustments.show', $adjustment)
            ->with('success', __('Adjustment :code approved and applied.', ['code' => $adjustment->code]));
    }

    public function reject(ReviewAdjustmentRequest $request, ReceiptAdjustment $adjustment): RedirectResponse
    {
        $this->adjustmentService->reject($adjustment, $request->validated('approval_note'), $request->user());

        return redirect()
            ->route('adjustments.show', $adjustment)
            ->with('success', __('Adjustment :code rejected.', ['code' => $adjustment->code]));
    }
}
