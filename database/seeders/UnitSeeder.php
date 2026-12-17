<?php

namespace Database\Seeders;

use App\Enums\CostingMethod;
use App\Enums\UnitType;
use App\Models\Department;
use App\Models\Unit;
use App\Models\UnitGroup;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UnitGroupSeeder::class,
            DepartmentSeeder::class,
        ]);

        $groupIds = UnitGroup::query()->pluck('id', 'slug');
        $departmentIds = Department::query()->pluck('id', 'code');

        $warehouses = [
            ['code' => 'DV01', 'name' => 'Kho Tham mưu - Thông tin', 'group' => 'tham-muu', 'department' => 'PB01'],
            ['code' => 'DV02', 'name' => 'Kho Tham mưu - Quân huấn', 'group' => 'tham-muu', 'department' => 'PB01'],
            ['code' => 'DV03', 'name' => 'Kho Công nghệ thông tin', 'group' => 'tham-muu', 'department' => 'PB01'],
            ['code' => 'DV04', 'name' => 'Kho công tác đảng, công tác chính trị', 'group' => 'chinh-tri', 'department' => 'PB02'],
            ['code' => 'DV05', 'name' => 'Kho Hậu cần - Quân lương', 'group' => 'hau-can', 'department' => 'PB03'],
            ['code' => 'DV06', 'name' => 'Kho Hậu cần - Quân trang', 'group' => 'hau-can', 'department' => 'PB03'],
            ['code' => 'DV07', 'name' => 'Kho Hậu cần - Doanh trại', 'group' => 'hau-can', 'department' => 'PB03'],
            ['code' => 'DV08', 'name' => 'Kho Hậu cần - Quân y (Thuốc thường xuyên)', 'group' => 'hau-can', 'department' => 'PB03'],
            ['code' => 'DV09', 'name' => 'Kho Kỹ thuật - Xe máy', 'group' => 'ky-thuat', 'department' => 'PB03'],
            ['code' => 'DV10', 'name' => 'Kho Kỹ thuật - Xăng dầu', 'group' => 'ky-thuat', 'department' => 'PB03'],
            ['code' => 'DV11', 'name' => 'Kho Kỹ thuật - Vũ Khí đạn', 'group' => 'ky-thuat', 'department' => 'PB03'],
            ['code' => 'DV12', 'name' => 'Kho Vật chất - Đào tạo', 'group' => 'khac', 'department' => 'PB04'],
            ['code' => 'DV13', 'name' => 'Kho Vật chất - Đào tạo sau đại học', 'group' => 'khac', 'department' => 'PB05'],
            ['code' => 'DV14', 'name' => 'Kho vật chất - Thông tin khoa học quân sự', 'group' => 'khac', 'department' => 'PB06'],
        ];

        foreach ($warehouses as $warehouse) {
            Unit::query()->updateOrCreate(
                ['code' => $warehouse['code']],
                [
                    'name' => $warehouse['name'],
                    'type' => UnitType::Warehouse,
                    'unit_group_id' => $groupIds->get($warehouse['group']),
                    'department_id' => $departmentIds->get($warehouse['department']),
                    'manager_name' => null,
                    'costing_method' => CostingMethod::Fifo,
                    'is_active' => true,
                ]
            );
        }
    }
}
