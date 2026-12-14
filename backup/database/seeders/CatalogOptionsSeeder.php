<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Gender;
use App\Models\OtherOption;
use App\Models\Size;
use App\Models\Style;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogOptionsSeeder extends Seeder
{
    public function run(): void
    {
        $this->seed(Category::class, [
            ['Men', 'men'], ['Women', 'women'], ['Boys', 'boys'], ['Girls', 'girls'],
            ['Kids', 'kids'], ['Infants', 'infants'], ['Unisex', 'unisex'],
            ['Sports', 'sports'], ['Formal', 'formal'], ['Casual', 'casual'],
            ['Ethnic', 'ethnic'], ['Safety & Industrial', 'safety'],
            ['Outdoor & Adventure', 'outdoor'], ['Comfort & Orthopedic', 'comfort'],
        ], true);

        $this->seed(Gender::class, [
            ['Men'], ['Women'], ['Boys'], ['Girls'], ['Kids'], ['Infants'], ['Unisex'],
        ]);

        $this->seed(Style::class, [
            ['Sports'], ['Formal'], ['Casual'], ['Ethnic'], ['Safety'], ['Outdoor'], ['Comfort'], ['Sandals'], ['Slippers'],
        ]);

        $this->seed(Brand::class, [
            ['Patel Shoe Line'], ['PSL Basics'], ['PSL Premium'], ['PSL Kids'],
        ]);

        $this->seed(Color::class, [
            ['Black', '#111111'], ['Brown', '#8B4513'], ['Tan', '#D2B48C'], ['White', '#FFFFFF'],
            ['Navy', '#001F3F'], ['Grey', '#808080'], ['Red', '#C41E3A'], ['Olive', '#556B2F'],
        ], false, true);

        $this->seed(Size::class, [
            ['5'], ['6'], ['7'], ['8'], ['9'], ['10'], ['11'], ['12'], ['13'],
            ['UK 3'], ['UK 4'], ['UK 5'],
        ]);

        $this->seed(OtherOption::class, [
            ['Leather'], ['Mesh'], ['Synthetic'], ['Waterproof'], ['Orthopedic Sole'], ['Steel Toe'],
        ]);
    }

    private function seed(string $model, array $rows, bool $withType = false, bool $withCode = false): void
    {
        foreach ($rows as $i => $row) {
            $name = $row[0];
            $payload = [
                'name' => $name,
                'slug' => Str::slug($name),
                'sort_order' => $i + 1,
                'is_active' => true,
            ];
            if ($withType) {
                $payload['type'] = $row[1] ?? Str::slug($name);
                $payload['description'] = $name.' footwear';
            }
            if ($withCode) {
                $payload['code'] = $row[1] ?? null;
            }

            $model::updateOrCreate(['slug' => $payload['slug']], $payload);
        }
    }
}
