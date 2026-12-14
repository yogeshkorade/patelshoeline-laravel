<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
{
    public function run(): void
    {
        $brands = [
            'Patel Shoe Line',
            'PSL Basics',
            'PSL Premium',
            'PSL Kids',
            'PSL Sports',
            'PSL Comfort',
            'Agra Walk',
            'Sadar Step',
            'Bata Partner Line',
            'Liberty Style Co',
        ];

        foreach ($brands as $i => $name) {
            Brand::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'code' => 'BR-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'sort_order' => $i + 1,
                    'is_active' => true,
                ]
            );
        }
    }
}
