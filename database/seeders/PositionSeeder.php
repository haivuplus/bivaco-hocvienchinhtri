<?php

namespace Database\Seeders;

use App\Models\Position;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PositionSeeder extends Seeder
{
    public function run(): void
    {
        $positions = [
            'Thủ kho',
            'Trợ lý',
            'Trưởng phòng',
            'Trưởng ban',
            'Phó trưởng phòng',
            'Phó trưởng ban',
            'Nhân viên',
            'Kế toán',
            'Thủ quỹ',
            'Giám đốc',
            'Phó giám đốc',
            'Chủ nhiệm chính trị',
            'Chủ nhiệm hậu cần - kỹ thuật',
        ];

        foreach ($positions as $name) {
            $slug = Str::slug($name);

            Position::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name]
            );
        }
    }
}
