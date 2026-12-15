<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private UserService $userService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'unit_id', 'role_id', 'is_active']);
        $users = $this->userService->paginate($filters);
        $roles = Role::query()->orderBy('id')->get(['id', 'name', 'label']);
        $units = Unit::query()->orderBy('code')->get(['id', 'code', 'name']);

        return view('warehouse.users.index', compact('users', 'filters', 'roles', 'units'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->userService->create($request->validated());

        return redirect()->route('users.index')->with('success', __('User created successfully.'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->userService->update($user, $request->validated(), $request->user());

        return redirect()->route('users.index')->with('success', __('User updated successfully.'));
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->userService->toggleStatus($user, $request->user());

        return redirect()->route('users.index')->with('success', __('User status updated successfully.'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->userService->delete($user, $request->user());

        return redirect()->route('users.index')->with('success', __('User deleted successfully.'));
    }
}
