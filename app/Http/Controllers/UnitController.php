<?php

namespace App\Http\Controllers;

use App\Enums\CostingMethod;
use App\Enums\UnitType;
use App\Http\Requests\Unit\StoreUnitRequest;
use App\Http\Requests\Unit\UpdateUnitRequest;
use App\Models\Unit;
use App\Services\LookupService;
use App\Services\UnitGroupService;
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
        private LookupService $lookupService,
        private UnitGroupService $unitGroupService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'type', 'unit_group_id', 'department_id']);
        $units = $this->unitService->paginate($filters, $request->user());
        $nextCode = $this->codeGenerator->next('units', 'DV', 2);
        $unitTypes = UnitType::selectable();
        $costingMethods = CostingMethod::unitDefaults();
        $unitGroups = $this->lookupService->selectedUnitGroups(old('unit_group_id'), true);
        $filterUnitGroups = $this->lookupService->selectedUnitGroups($filters['unit_group_id'] ?? null);
        $departments = $this->lookupService->selectedDepartments(old('department_id'));
        $filterDepartments = $this->lookupService->selectedDepartments($filters['department_id'] ?? null);
        $groupRecords = has_permission(['unit_groups.view', 'unit_groups.create', 'unit_groups.edit', 'unit_groups.delete'])
            ? $this->unitGroupService->paginate(10)
            : null;

        return view('warehouse.units.index', compact(
            'units',
            'filters',
            'nextCode',
            'unitTypes',
            'costingMethods',
            'unitGroups',
            'filterUnitGroups',
            'departments',
            'filterDepartments',
            'groupRecords',
        ));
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
