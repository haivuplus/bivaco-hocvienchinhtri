<?php

namespace Database\Seeders;

use App\Models\UnitGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UnitGroupSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            'Tham mưu',
            'Chính trị',
            'Hậu cần',
            'Kỹ thuật',
            'Khác',
        ];

        foreach ($groups as $name) {
            $slug = Str::slug($name);

            UnitGroup::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name]
            );
        }
    }
}
