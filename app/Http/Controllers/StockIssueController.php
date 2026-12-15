<?php

namespace App\Http\Controllers;

use App\Enums\CostingMethod;
use App\Enums\IssueReason;
use App\Enums\IssueStatus;
use App\Http\Requests\Issue\CancelStockIssueRequest;
use App\Http\Requests\Issue\PreviewAllocationRequest;
use App\Http\Requests\Issue\StoreStockIssueRequest;
use App\Models\Item;
use App\Models\StockIssue;
use App\Models\Unit;
use App\Models\UnitItemStock;
use App\Services\StockIssueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockIssueController extends Controller
{
    public function __construct(
        private StockIssueService $issueService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only(['search', 'unit_id', 'item_id', 'reason', 'status', 'from_date', 'to_date']);
        $issues = $this->issueService->paginate($filters, $user);

        $units = Unit::query()->accessibleBy($user)->active()->orderBy('code')->get(['id', 'code', 'name', 'costing_method']);
        $allUnits = Unit::query()->active()->orderBy('code')->get(['id', 'code', 'name']);
        $items = Item::query()->active()->orderBy('code')->get(['id', 'code', 'name', 'unit_of_measure']);
        $reasons = IssueReason::cases();
        $statuses = IssueStatus::cases();
        $costingMethods = CostingMethod::cases();

        return view('warehouse.issues.index', compact(
            'issues',
            'filters',
            'units',
            'allUnits',
            'items',
            'reasons',
            'statuses',
            'costingMethods'
        ));
    }

    public function store(StoreStockIssueRequest $request): RedirectResponse
    {
        $issue = $this->issueService->create($request->validated(), $request->user());

        return redirect()
            ->route('issues.show', $issue)
            ->with('success', __('Issue voucher :code saved successfully.', ['code' => $issue->code]));
    }

    public function show(Request $request, StockIssue $issue): View
    {
        if (! $request->user()->canAccessUnit($issue->unit_id)) {
            abort(403);
        }

        $issue->load([
            'unit:id,code,name,costing_method',
            'destinationUnit:id,code,name',
            'creator:id,name',
            'canceller:id,name',
            'items.item:id,code,name,unit_of_measure',
            'allocations.item:id,code,name,unit_of_measure',
            'allocations.receiptItem.receipt:id,code,receipt_date',
            'adjustmentImpacts.adjustment:id,code,approved_at,reason',
        ]);

        return view('warehouse.issues.show', compact('issue'));
    }

    public function cancel(CancelStockIssueRequest $request, StockIssue $issue): RedirectResponse
    {
        $this->issueService->cancel($issue, $request->validated('cancel_reason'), $request->user());

        return redirect()
            ->route('issues.show', $issue)
            ->with('success', __('Issue voucher :code cancelled successfully.', ['code' => $issue->code]));
    }

    public function previewAllocation(PreviewAllocationRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $unitId = (int) $validated['unit_id'];

        if (! $request->user()->canAccessUnit($unitId)) {
            return response()->json([
                'error' => true,
                'message' => __('You do not have access to this unit.'),
            ], 403);
        }

        $preview = $this->issueService->previewAllocation(
            $unitId,
            $validated['items'],
            $validated['costing_method'] ?? null
        );

        return response()->json([
            'error' => false,
            'data' => $preview,
        ]);
    }

    public function availableLots(Request $request): JsonResponse
    {
        $unitId = (int) $request->integer('unit_id');
        $itemId = (int) $request->integer('item_id');

        if (! $unitId || ! $itemId) {
            return response()->json(['error' => false, 'data' => ['on_hand_qty' => 0, 'lots' => []]]);
        }

        if (! $request->user()->canAccessUnit($unitId)) {
            return response()->json(['error' => true, 'message' => __('Access denied.')], 403);
        }

        $stock = UnitItemStock::query()
            ->where('unit_id', $unitId)
            ->where('item_id', $itemId)
            ->first(['on_hand_qty', 'avg_unit_cost']);

        $lots = $this->issueService->availableLots($unitId, $itemId);

        return response()->json([
            'error' => false,
            'data' => [
                'on_hand_qty' => (float) ($stock?->on_hand_qty ?? 0),
                'avg_unit_cost' => (float) ($stock?->avg_unit_cost ?? 0),
                'lots' => $lots->map(fn ($lot) => [
                    'id' => $lot->id,
                    'receipt_code' => $lot->receipt?->code,
                    'receipt_date' => $lot->receipt?->receipt_date?->format('d/m/Y'),
                    'remaining_qty' => (float) $lot->remaining_qty,
                    'effective_unit_price' => (float) $lot->effective_unit_price,
                ])->values(),
            ],
        ]);
    }
}
