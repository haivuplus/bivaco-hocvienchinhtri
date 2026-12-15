<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RolePermissionService
{
    public function getMatrixData(): array
    {
        $roles = Role::query()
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
