<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $modules = config('permissions', []);
        $validNames = [];

        foreach ($modules as $module) {
            $moduleName = $module['name'];

            foreach ($module['childs'] ?? [] as $child) {
                $fullName = $moduleName.'.'.$child['name'];
                $validNames[] = $fullName;

                Permission::query()->updateOrCreate(
                    ['name' => $fullName],
                    [
                        'module' => $moduleName,
                        'description' => $child['description'] ?? $fullName,
                    ]
                );
            }
        }

        if (! empty($validNames)) {
            Permission::query()->whereNotIn('name', $validNames)->delete();
        }
    }
}
