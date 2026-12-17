<?php

namespace App\Http\Controllers;

use App\Http\Requests\Department\StoreDepartmentRequest;
use App\Http\Requests\Department\UpdateDepartmentRequest;
use App\Models\Department;
use App\Services\DepartmentService;
use App\Services\WarehouseCodeGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function __construct(
        private DepartmentService $departmentService,
        private WarehouseCodeGenerator $codeGenerator,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search']);
        $departments = $this->departmentService->paginate($filters);
        $nextCode = $this->codeGenerator->next('departments', 'PB', 2);

        return view('warehouse.departments.index', compact('departments', 'filters', 'nextCode'));
    }

    public function store(StoreDepartmentRequest $request): RedirectResponse|JsonResponse
    {
        $department = $this->departmentService->create($request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'error' => false,
                'message' => __('Department created successfully.'),
                'data' => [
                    'id' => $department->id,
                    'code' => $department->code,
                    'name' => $department->name,
                    'slug' => $department->slug,
                ],
            ], 201);
        }

        return redirect()
            ->route('departments.index')
            ->with('success', __('Department created successfully.'));
    }

    public function update(UpdateDepartmentRequest $request, Department $department): RedirectResponse
    {
        $this->departmentService->update($department, $request->validated());

        return redirect()
            ->route('departments.index')
            ->with('success', __('Department updated successfully.'));
    }

    public function destroy(Department $department): RedirectResponse
    {
        $this->departmentService->delete($department);

        return redirect()
            ->route('departments.index')
            ->with('success', __('Department deleted successfully.'));
    }
}
