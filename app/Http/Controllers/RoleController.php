<?php

namespace App\Http\Controllers;

use App\Http\Requests\Role\UpdateRoleMatrixRequest;
use App\Services\RolePermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(
        private RolePermissionService $rolePermissionService,
    ) {}

    public function index(): View
    {
        $matrixData = $this->rolePermissionService->getMatrixData();

        return view('warehouse.roles.index', $matrixData);
    }

    public function updateMatrix(UpdateRoleMatrixRequest $request): RedirectResponse
    {
        $this->rolePermissionService->syncMatrix($request->validated('matrix', []));

        return redirect()->route('roles.index')->with('success', __('Permission configuration saved successfully.'));
    }
}
