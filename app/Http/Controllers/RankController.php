<?php

namespace App\Http\Controllers;

use App\Http\Requests\Rank\StoreRankRequest;
use App\Http\Requests\Rank\UpdateRankRequest;
use App\Models\Rank;
use App\Services\RankService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RankController extends Controller
{
    public function __construct(
        private RankService $rankService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search']);
        $ranks = $this->rankService->paginate($filters);

        return view('warehouse.ranks.index', compact('ranks', 'filters'));
    }

    public function store(StoreRankRequest $request): RedirectResponse|JsonResponse
    {
        $rank = $this->rankService->create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'error' => false,
                'message' => __('Rank created successfully.'),
                'data' => [
                    'id' => $rank->id,
                    'name' => $rank->name,
                    'slug' => $rank->slug,
                ],
            ], 201);
        }

        return redirect()
            ->route('ranks.index')
            ->with('success', __('Rank created successfully.'));
    }

    public function update(UpdateRankRequest $request, Rank $rank): RedirectResponse
    {
        $this->rankService->update($rank, $request->validated());

        return redirect()
            ->route('ranks.index')
            ->with('success', __('Rank updated successfully.'));
    }

    public function destroy(Rank $rank): RedirectResponse
    {
        $this->rankService->delete($rank);

        return redirect()
            ->route('ranks.index')
            ->with('success', __('Rank deleted successfully.'));
    }
}
