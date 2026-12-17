<?php

namespace Database\Seeders;

use App\Models\Rank;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RankSeeder extends Seeder
{
    public function run(): void
    {
        $ranks = [
            'Thiếu úy',
            'Thiếu úy QNCN',
            'Trung úy',
            'Trung úy QNCN',
            'Thượng úy',
            'Thượng úy QNCN',
            'Đại úy',
            'Đại úy QNCN',
            'Thiếu tá',
            'Thiếu tá QNCN',
            'Trung tá',
            'Trung tá QNCN',
            'Thượng tá',
            'Thượng tá QNCN',
            'Đại tá',
            'Thiếu tướng',
            'Trung tướng',
        ];

        foreach ($ranks as $name) {
            $slug = Str::slug($name);

            Rank::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name]
            );
        }
    }
}
