<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $allPermissions = Permission::query()->pluck('id', 'name');

        $definitions = [
            'system_admin' => [
                'label' => 'System Administrator',
                'description' => 'Full system administration and permission control',
                'is_system' => true,
                'permissions' => $allPermissions->keys()->all(),
            ],
            'executive' => [
                'label' => 'Executive / Consolidation',
                'description' => 'Organization-wide oversight, reports, and adjustment approvals',
                'is_system' => true,
                'permissions' => [
                    'dashboard.view',
                    'receipts.view',
                    'receipts.print',
                    'issues.view',
                    'issues.print',
                    'adjustments.view',
                    'adjustments.approve',
                    'discrepancies.view',
                    'discrepancies.resolve',
                    'inventory.view',
                    'reports.view_unit',
                    'reports.view_all',
                    'reports.export',
                ],
            ],
            'accountant' => [
                'label' => 'Accountant',
                'description' => 'Receipt/issue control, document adjustments, discrepancy resolution, and consolidated reports',
                'is_system' => false,
                'permissions' => [
                    'dashboard.view',
                    'receipts.view',
                    'receipts.create',
                    'receipts.edit',
                    'receipts.cancel',
                    'receipts.upload_attachment',
                    'receipts.print',
                    'issues.view',
                    'issues.create',
                    'issues.cancel',
                    'issues.print',
                    'adjustments.view',
                    'adjustments.create',
                    'adjustments.approve',
                    'discrepancies.view',
                    'discrepancies.resolve',
                    'inventory.view',
                    'reports.view_unit',
                    'reports.view_all',
                    'reports.export',
                ],
            ],
            'warehouse_keeper' => [
                'label' => 'Unit Warehouse Keeper',
                'description' => 'Operates receipts, issues, document uploads, and adjustment requests within assigned unit',
                'is_system' => false,
                'permissions' => [
                    'dashboard.view',
                    'receipts.view',
                    'receipts.create',
                    'receipts.upload_attachment',
                    'receipts.print',
                    'issues.view',
                    'issues.create',
                    'issues.print',
                    'adjustments.view',
                    'adjustments.create',
                    'discrepancies.view',
                    'inventory.view',
                    'reports.view_unit',
                ],
            ],
            'viewer' => [
                'label' => 'Viewer',
                'description' => 'Read-only access to dashboard, inventory, and unit reports',
                'is_system' => false,
                'permissions' => [
                    'dashboard.view',
                    'receipts.view',
                    'issues.view',
                    'inventory.view',
                    'reports.view_unit',
                ],
            ],
        ];

        foreach ($definitions as $name => $definition) {
            $role = Role::query()->updateOrCreate(
                ['name' => $name],
                [
                    'label' => $definition['label'],
                    'description' => $definition['description'],
                    'is_system' => $definition['is_system'],
                ]
            );

            $permissionIds = $allPermissions
                ->only($definition['permissions'])
                ->values()
                ->all();

            if ($role->wasRecentlyCreated || $name === 'system_admin') {
                $role->permissions()->sync($permissionIds);
            }
        }
    }
}
