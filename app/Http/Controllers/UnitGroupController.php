<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnitGroup\StoreUnitGroupRequest;
use App\Http\Requests\UnitGroup\UpdateUnitGroupRequest;
use App\Models\UnitGroup;
use App\Services\UnitGroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class UnitGroupController extends Controller
{
    public function __construct(
        private UnitGroupService $unitGroupService,
    ) {}

    public function store(StoreUnitGroupRequest $request): RedirectResponse|JsonResponse
    {
        $group = $this->unitGroupService->create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'error' => false,
                'message' => __('Unit group created successfully.'),
                'data' => [
                    'id' => $group->id,
                    'name' => $group->name,
                    'slug' => $group->slug,
                ],
            ], 201);
        }

        return redirect()
            ->route('units.index')
            ->with('success', __('Unit group created successfully.'));
    }

    public function update(UpdateUnitGroupRequest $request, UnitGroup $unitGroup): RedirectResponse
    {
        $this->unitGroupService->update($unitGroup, $request->validated());

        return redirect()
            ->route('units.index')
            ->with('success', __('Unit group updated successfully.'));
    }

    public function destroy(UnitGroup $unitGroup): RedirectResponse
    {
        $this->unitGroupService->delete($unitGroup);

        return redirect()
            ->route('units.index')
            ->with('success', __('Unit group deleted successfully.'));
    }
}
