<?php

namespace App\Support;

use App\Models\Product;

class CatalogProduct
{
    public static function present(Product $product): array
    {
        $product->loadMissing([
            'category:id,name,slug',
            'sizeOptions',
            'colorOptions',
            'brands',
            'genders',
            'styles',
            'images',
        ]);

        $sizes = $product->sizeOptions->pluck('name')->filter()->values();
        if ($sizes->isEmpty()) {
            $sizes = collect(self::list($product->getAttributes()['sizes'] ?? null));
        }

        $colors = $product->colorOptions->pluck('name')->filter()->values();
        if ($colors->isEmpty()) {
            $colors = collect(self::list($product->getAttributes()['colors'] ?? null));
        }

        $genders = $product->genders->pluck('name')->filter()->values();
        if ($genders->isEmpty() && filled($product->gender)) {
            $genders = collect([$product->gender]);
        }

        $styles = $product->styles->pluck('name')->filter()->values();
        if ($styles->isEmpty() && filled($product->style)) {
            $styles = collect([$product->style]);
        }

        $images = $product->images
            ->map(fn ($media) => $media->url)
            ->filter()
            ->values();
        if ($images->isEmpty() && $product->primary_image_url) {
            $images = collect([$product->primary_image_url]);
        }

        return [
            'id' => $product->id,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'name' => $product->model_article ?: $product->name,
            'description' => $product->description,
            'price' => (float) $product->effective_price,
            'list_price' => (float) $product->price,
            'stock' => (int) $product->stock,
            'image' => $product->primary_image_url,
            'images' => $images->all(),
            'brand' => $product->brands->pluck('name')->filter()->join(', ') ?: ($product->brand ?: 'Patel Shoe Line'),
            'category' => $product->category?->name,
            'category_slug' => $product->category?->slug,
            'gender' => $genders->first(),
            'style' => $styles->first(),
            'genders' => $genders->values()->all(),
            'styles' => $styles->values()->all(),
            'sizes' => $sizes->values()->all(),
            'colors' => $colors->values()->all(),
            'min_qty' => 6,
            'is_featured' => (bool) $product->is_featured,
        ];
    }

    private static function list(mixed $value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);

            return is_array($decoded) ? array_values($decoded) : [];
        }

        return [];
    }
}
