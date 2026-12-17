<?php

namespace App\Http\Controllers;

use App\Services\LookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    public function __construct(
        private LookupService $lookupService,
    ) {}

    public function units(Request $request): JsonResponse
    {
        $scope = (string) $request->query('scope', 'accessible');

        if ($scope === 'destination' && ! has_permission(['issues.create', 'issues.view'])) {
            return response()->json(['error' => true, 'message' => __('You do not have permission to perform this action.')], 403);
        }

        if ($scope === 'manage' && ! has_permission(['users.view', 'users.create', 'users.edit'])) {
            return response()->json(['error' => true, 'message' => __('You do not have permission to perform this action.')], 403);
        }

        $data = $this->lookupService->searchUnits($request->user(), $request->only([
            'q',
            'page',
            'scope',
            'active_only',
            'with_costing',
            'include_all_units',
        ]));

        return response()->json(array_merge(['error' => false], $data));
    }

    public function items(Request $request): JsonResponse
    {
        $data = $this->lookupService->searchItems($request->only([
            'q',
            'page',
            'active_only',
            'with_uom',
            'exclude_ids',
        ]));

        return response()->json(array_merge(['error' => false], $data));
    }

    public function itemCategories(Request $request): JsonResponse
    {
        $data = $this->lookupService->searchItemCategories($request->only(['q', 'page']));

        return response()->json(array_merge(['error' => false], $data));
    }

    public function positions(Request $request): JsonResponse
    {
        $data = $this->lookupService->searchPositions($request->only(['q', 'page']));

        return response()->json(array_merge(['error' => false], $data));
    }

    public function ranks(Request $request): JsonResponse
    {
        $data = $this->lookupService->searchRanks($request->only(['q', 'page']));

        return response()->json(array_merge(['error' => false], $data));
    }

    public function unitGroups(Request $request): JsonResponse
    {
        $data = $this->lookupService->searchUnitGroups($request->only(['q', 'page']));

        return response()->json(array_merge(['error' => false], $data));
    }

    public function departments(Request $request): JsonResponse
    {
        $data = $this->lookupService->searchDepartments($request->only(['q', 'page']));

        return response()->json(array_merge(['error' => false], $data));
    }

    public function transferIssues(Request $request): JsonResponse
    {
        $data = $this->lookupService->searchTransferIssues($request->user(), $request->only(['q', 'page']));

        return response()->json(array_merge(['error' => false], $data));
    }
}
