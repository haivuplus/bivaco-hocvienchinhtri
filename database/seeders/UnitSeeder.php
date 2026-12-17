<?php

namespace Database\Seeders;

use App\Enums\CostingMethod;
use App\Enums\UnitType;
use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $warehouses = [
            ['code' => 'DV01', 'name' => 'Kho Tham mưu - Thông tin'],
            ['code' => 'DV02', 'name' => 'Kho Tham mưu - Quân huấn'],
            ['code' => 'DV03', 'name' => 'Kho Công nghệ thông tin'],
            ['code' => 'DV04', 'name' => 'Kho công tác đảng, công tác chính trị'],
            ['code' => 'DV05', 'name' => 'Kho Hậu cần - Quân lương'],
            ['code' => 'DV06', 'name' => 'Kho Hậu cần - Quân trang'],
            ['code' => 'DV07', 'name' => 'Kho Hậu cần - Doanh trại'],
            ['code' => 'DV08', 'name' => 'Kho Hậu cần - Quân y (Thuốc thường xuyên)'],
            ['code' => 'DV09', 'name' => 'Kho Kỹ thuật - Xe máy'],
            ['code' => 'DV10', 'name' => 'Kho Kỹ thuật - Xăng dầu'],
            ['code' => 'DV11', 'name' => 'Kho Kỹ thuật - Vũ Khí đạn'],
            ['code' => 'DV12', 'name' => 'Kho Vật chất - Đào tạo'],
            ['code' => 'DV13', 'name' => 'Kho Vật chất - Đào tạo sau đại học'],
            ['code' => 'DV14', 'name' => 'Kho vật chất - Thông tin khoa học quân sự'],
        ];

        foreach ($warehouses as $warehouse) {
            Unit::query()->updateOrCreate(
                ['code' => $warehouse['code']],
                [
                    'name' => $warehouse['name'],
                    'type' => UnitType::Warehouse,
                    'manager_name' => null,
                    'costing_method' => CostingMethod::Fifo,
                    'is_active' => true,
                ]
            );
        }
    }
}
