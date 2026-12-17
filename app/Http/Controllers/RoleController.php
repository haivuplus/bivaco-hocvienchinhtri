<?php

namespace App\Http\Controllers;

use App\Http\Requests\Role\StoreRoleRequest;
use App\Http\Requests\Role\UpdateRoleMatrixRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Models\Role;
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

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $this->rolePermissionService->createRole($request->validated());

        return redirect()->route('roles.index')->with('success', __('Role created successfully.'));
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $this->rolePermissionService->updateRole($role, $request->validated());

        return redirect()->route('roles.index')->with('success', __('Role updated successfully.'));
    }

    public function destroy(Role $role): RedirectResponse
    {
        $this->rolePermissionService->deleteRole($role);

        return redirect()->route('roles.index')->with('success', __('Role deleted successfully.'));
    }

    public function updateMatrix(UpdateRoleMatrixRequest $request): RedirectResponse
    {
        $this->rolePermissionService->syncMatrix($request->validated('matrix', []));

        return redirect()->route('roles.index')->with('success', __('Permission configuration saved successfully.'));
    }
}
