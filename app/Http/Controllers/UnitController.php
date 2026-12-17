<?php

namespace App\Http\Controllers;

use App\Enums\CostingMethod;
use App\Enums\UnitType;
use App\Http\Requests\Unit\StoreUnitRequest;
use App\Http\Requests\Unit\UpdateUnitRequest;
use App\Models\Unit;
use App\Services\UnitService;
use App\Services\WarehouseCodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function __construct(
        private UnitService $unitService,
        private WarehouseCodeGenerator $codeGenerator,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'type']);
        $units = $this->unitService->paginate($filters, $request->user());
        $nextCode = $this->codeGenerator->next('units', 'DV', 2);
        $unitTypes = UnitType::selectable();
        $costingMethods = CostingMethod::unitDefaults();

        return view('warehouse.units.index', compact('units', 'filters', 'nextCode', 'unitTypes', 'costingMethods'));
    }

    public function store(StoreUnitRequest $request): RedirectResponse
    {
        $this->unitService->create($request->validated());

        return redirect()->route('units.index')->with('success', __('Unit created successfully.'));
    }

    public function update(UpdateUnitRequest $request, Unit $unit): RedirectResponse
    {
        if (! $request->user()->canAccessUnit($unit->id)) {
            abort(403);
        }

        $this->unitService->update($unit, $request->validated());

        return redirect()->route('units.index')->with('success', __('Unit updated successfully.'));
    }

    public function destroy(Request $request, Unit $unit): RedirectResponse
    {
        if (! $request->user()->canAccessUnit($unit->id)) {
            abort(403);
        }

        $this->unitService->delete($unit);

        return redirect()->route('units.index')->with('success', __('Unit deleted successfully.'));
    }
}
