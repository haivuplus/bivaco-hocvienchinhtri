<?php

namespace App\Http\Controllers;

use App\Http\Requests\Position\StorePositionRequest;
use App\Http\Requests\Position\UpdatePositionRequest;
use App\Models\Position;
use App\Services\PositionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PositionController extends Controller
{
    public function __construct(
        private PositionService $positionService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search']);
        $positions = $this->positionService->paginate($filters);

        return view('warehouse.positions.index', compact('positions', 'filters'));
    }

    public function store(StorePositionRequest $request): RedirectResponse|JsonResponse
    {
        $position = $this->positionService->create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'error' => false,
                'message' => __('Position created successfully.'),
                'data' => [
                    'id' => $position->id,
                    'name' => $position->name,
                    'slug' => $position->slug,
                ],
            ], 201);
        }

        return redirect()
            ->route('positions.index')
            ->with('success', __('Position created successfully.'));
    }

    public function update(UpdatePositionRequest $request, Position $position): RedirectResponse
    {
        $this->positionService->update($position, $request->validated());

        return redirect()
            ->route('positions.index')
            ->with('success', __('Position updated successfully.'));
    }

    public function destroy(Position $position): RedirectResponse
    {
        $this->positionService->delete($position);

        return redirect()
            ->route('positions.index')
            ->with('success', __('Position deleted successfully.'));
    }
}
