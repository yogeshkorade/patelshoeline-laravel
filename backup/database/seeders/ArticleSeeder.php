<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Gender;
use App\Models\Product;
use App\Models\Size;
use App\Models\Style;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ArticleSeeder extends Seeder
{
    public function run(): void
    {
        $brandIds = Brand::pluck('id', 'slug');
        $categoryIds = Category::pluck('id', 'slug');
        $genderIds = Gender::pluck('id', 'slug');
        $styleIds = Style::pluck('id', 'slug');
        $colorIds = Color::pluck('id')->take(3)->values()->all();
        $sizeIds = Size::pluck('id')->take(5)->values()->all();

        $articles = [
            ['PSL-Runner-X', 'patel-shoe-line', 'men', 'men', 'sports', 1299, 25, true],
            ['PSL-Office-Pro', 'psl-premium', 'formal', 'men', 'formal', 1899, 18, true],
            ['PSL-Daily-Walk', 'psl-basics', 'casual', 'unisex', 'casual', 999, 40, true],
            ['PSL-Kids-Play', 'psl-kids', 'kids', 'kids', 'casual', 799, 30, false],
            ['PSL-Ethnic-Mojari', 'patel-shoe-line', 'ethnic', 'men', 'ethnic', 1499, 15, true],
            ['PSL-Trail-Lite', 'psl-sports', 'outdoor', 'unisex', 'outdoor', 2199, 12, false],
            ['PSL-Ortho-Ease', 'psl-comfort', 'comfort', 'unisex', 'comfort', 1699, 20, false],
            ['PSL-Safety-Steel', 'patel-shoe-line', 'safety', 'men', 'safety', 2499, 10, false],
            ['Agra-Classic-Derby', 'agra-walk', 'formal', 'men', 'formal', 1599, 22, false],
            ['Sadar-Slip-On', 'sadar-step', 'casual', 'women', 'casual', 899, 28, false],
            ['PSL-Girl-Sparkle', 'psl-kids', 'girls', 'girls', 'casual', 749, 16, false],
            ['PSL-Boy-Active', 'psl-kids', 'boys', 'boys', 'sports', 849, 19, false],
        ];

        foreach ($articles as $i => [$model, $brandSlug, $catSlug, $genderSlug, $styleSlug, $price, $stock, $featured]) {
            $product = Product::updateOrCreate(
                ['sku' => 'ART-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT)],
                [
                    'model_article' => $model,
                    'name' => $model,
                    'slug' => Str::slug($model),
                    'description' => $model.' — demo article for Patel Shoe Line catalog.',
                    'brand' => Str::title(str_replace('-', ' ', $brandSlug)),
                    'gender' => $genderSlug,
                    'style' => $styleSlug,
                    'category_id' => $categoryIds[$catSlug] ?? $categoryIds->first(),
                    'price' => $price,
                    'sale_price' => $featured ? round($price * 0.9, 2) : null,
                    'stock' => $stock,
                    'is_featured' => $featured,
                    'is_active' => true,
                ]
            );

            if ($categoryIds->has($catSlug)) {
                $product->categories()->syncWithoutDetaching([$categoryIds[$catSlug]]);
            }
            if ($genderIds->has($genderSlug)) {
                $product->genders()->syncWithoutDetaching([$genderIds[$genderSlug]]);
            }
            if ($styleIds->has($styleSlug)) {
                $product->styles()->syncWithoutDetaching([$styleIds[$styleSlug]]);
            }
            if ($brandIds->has($brandSlug)) {
                $product->brands()->syncWithoutDetaching([$brandIds[$brandSlug]]);
            }
            if ($colorIds) {
                $product->colorOptions()->syncWithoutDetaching($colorIds);
            }
            if ($sizeIds) {
                $product->sizeOptions()->syncWithoutDetaching($sizeIds);
            }
        }
    }
}
