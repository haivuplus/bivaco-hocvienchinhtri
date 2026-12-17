<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['code' => 'PB01', 'name' => 'Văn phòng'],
            ['code' => 'PB02', 'name' => 'Phòng Chính trị'],
            ['code' => 'PB03', 'name' => 'Phòng Hậu cần, kỹ thuật'],
            ['code' => 'PB04', 'name' => 'Phòng Đào tạo'],
            ['code' => 'PB05', 'name' => 'Phòng Sau đại học'],
            ['code' => 'PB06', 'name' => 'Phòng Khoa học quân sự'],
        ];

        foreach ($departments as $department) {
            Department::query()->updateOrCreate(
                ['code' => $department['code']],
                [
                    'name' => $department['name'],
                    'slug' => Str::slug($department['name']),
                    'is_active' => true,
                ]
            );
        }
    }
}
