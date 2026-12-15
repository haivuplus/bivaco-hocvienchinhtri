<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Unit;
use App\Services\InventoryReportService;
use App\Services\LookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        private InventoryReportService $reportService,
        private LookupService $lookupService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only(['search', 'unit_id', 'item_id', 'stock_status', 'min_qty', 'max_qty']);
        $stocks = $this->reportService->paginateInventory($filters, $user);

        $units = $this->lookupService->selectedUnits($user, $filters['unit_id'] ?? null);
        $items = $this->lookupService->selectedItems(! empty($filters['item_id']) ? [$filters['item_id']] : []);

        return view('warehouse.inventory.index', compact('stocks', 'filters', 'units', 'items'));
    }

    public function lots(Request $request, Unit $unit, Item $item): JsonResponse
    {
        if (! $request->user()->canAccessUnit($unit->id)) {
            return response()->json(['error' => true, 'message' => __('Access denied.')], 403);
        }

        $lots = $this->reportService->getUnitItemLots($unit->id, $item->id);
        $movements = $this->reportService->getUnitItemMovements($unit->id, $item->id);

        return response()->json([
            'error' => false,
            'data' => [
                'unit_name' => $unit->name,
                'item_name' => $item->name,
                'unit_of_measure' => $item->unit_of_measure,
                'lots' => $lots->map(fn ($lot) => [
                    'id' => $lot->id,
                    'receipt_code' => $lot->receipt?->code,
                    'receipt_date' => $lot->receipt?->receipt_date?->format('d/m/Y'),
                    'source_doc_no' => $lot->receipt?->source_doc_no,
                    'effective_qty' => format_qty($lot->effective_qty),
                    'issued_qty' => format_qty($lot->issued_qty),
                    'remaining_qty' => format_qty($lot->remaining_qty),
                    'effective_unit_price' => format_money($lot->effective_unit_price),
                    'remaining_value' => format_money((float) $lot->remaining_qty * (float) $lot->effective_unit_price),
                ])->values(),
                'movements' => $movements->map(fn ($m) => [
                    'date' => $m->movement_date?->format('d/m/Y'),
                    'type' => $m->movement_type->label(),
                    'reference_code' => $m->reference_code,
                    'qty_change' => format_qty($m->qty_change),
                    'unit_cost' => format_money($m->unit_cost),
                    'balance_qty_after' => format_qty($m->balance_qty_after),
                    'actor_name' => $m->actor?->name,
                ])->values(),
            ],
        ]);
    }
}
