<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RolePermissionService
{
    public function getMatrixData(): array
    {
        $roles = Role::query()
            ->withCount('users')
            ->with('permissions:id,name')
            ->orderBy('id')
            ->get();

        $permissions = Permission::query()
            ->orderBy('id')
            ->get()
            ->groupBy('module');

        $rolePermissionsMap = [];
        foreach ($roles as $role) {
            $rolePermissionsMap[$role->id] = $role->permissions->pluck('id')->all();
        }

        return [
            'roles' => $roles,
            'groupedPermissions' => $permissions,
            'rolePermissionsMap' => $rolePermissionsMap,
            'moduleLabels' => $this->moduleLabels(),
        ];
    }

    /**
     * Update permission matrix across roles cleanly inside a transaction.
     *
     * @param  array<int|string, array<int|string>>  $matrix
     */
    public function syncMatrix(array $matrix): void
    {
        $roles = Role::query()->get();
        $validPermissionIds = Permission::query()->pluck('id')->all();

        DB::transaction(function () use ($roles, $matrix, $validPermissionIds) {
            foreach ($roles as $role) {
                $submitted = collect($matrix[$role->id] ?? [])
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn ($id) => in_array($id, $validPermissionIds, true))
                    ->unique()
                    ->values()
                    ->all();

                // Always keep system_admin able to manage roles so admins never lock themselves out
                if ($role->name === 'system_admin') {
                    $essentialIds = Permission::query()
                        ->whereIn('name', ['roles.view', 'roles.edit', 'users.view', 'dashboard.view'])
                        ->pluck('id')
                        ->all();
                    $submitted = array_values(array_unique(array_merge($submitted, $essentialIds)));
                }

                $role->permissions()->sync($submitted);
            }
        });
    }

    public function createRole(array $data): Role
    {
        $label = trim((string) $data['label']);
        $description = isset($data['description']) ? trim((string) $data['description']) : '';

        return Role::query()->create([
            'name' => $this->uniqueRoleCode($label),
            'label' => $label,
            'description' => $description !== '' ? $description : null,
            'is_system' => false,
        ]);
    }

    public function updateRole(Role $role, array $data): Role
    {
        $label = trim((string) $data['label']);
        $description = isset($data['description']) ? trim((string) $data['description']) : '';

        $role->update([
            'label' => $label,
            'description' => $description !== '' ? $description : null,
        ]);

        return $role->refresh();
    }

    public function deleteRole(Role $role): void
    {
        if ($role->is_system) {
            throw ValidationException::withMessages([
                'role' => __('Cannot delete a system role.'),
            ]);
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => __('Cannot delete a role that is assigned to users.'),
            ]);
        }

        $role->delete();
    }

    private function uniqueRoleCode(string $label): string
    {
        $base = Str::slug($label, '_');
        if ($base === '') {
            $base = 'role';
        }
        $base = Str::limit($base, 50, '');

        $code = $base;
        $counter = 2;

        while (Role::query()->where('name', $code)->exists()) {
            $code = "{$base}_{$counter}";
            $counter++;
        }

        return $code;
    }

    /**
     * @return Collection<string, string>
     */
    protected function moduleLabels(): Collection
    {
        return collect(config('permissions', []))
            ->mapWithKeys(fn (array $module) => [
                $module['name'] => $module['description'] ?? $module['name'],
            ]);
    }
}
