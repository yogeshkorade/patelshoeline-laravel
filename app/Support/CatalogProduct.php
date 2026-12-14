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

        $colors = $product->availableColorNames();
        $unavailableColors = $product->unavailableColorNames();
        if ($colors->isEmpty() && $unavailableColors->isEmpty()) {
            $colors = collect(self::list($product->getAttributes()['colors'] ?? null));
        }

        $productImages = $product->images
            ->map(fn ($media) => $media->url)
            ->filter()
            ->values();
        if ($productImages->isEmpty() && $product->primary_image_url) {
            $productImages = collect([$product->primary_image_url]);
        }

        $basePrice = (float) $product->effective_price;
        $colorVariants = $product->colorOptions->map(function ($color) use ($product, $basePrice, $productImages) {
            $available = $product->isColorAvailable($color);
            $pivotPrice = $color->pivot->price ?? null;
            $hasPivotPrice = $pivotPrice !== null && $pivotPrice !== '';
            $colorImage = $product->imageUrlForColor($color->name);
            $colorImages = $colorImage ? [$colorImage] : [];
            $fallback = $productImages->all();

            return [
                'id' => (int) $color->id,
                'name' => $color->name,
                'is_available' => $available,
                'price' => $hasPivotPrice ? (float) $pivotPrice : $basePrice,
                'price_override' => $hasPivotPrice ? (float) $pivotPrice : null,
                'image' => $colorImage ?: ($fallback[0] ?? $product->primary_image_url),
                'images' => $colorImages,
                'has_custom_image' => (bool) $colorImage,
                'has_custom_price' => $hasPivotPrice && abs((float) $pivotPrice - $basePrice) > 0.00001,
            ];
        })->values();

        // Default gallery = product images + every colour image (unique, stable order).
        $images = $productImages
            ->concat($colorVariants->pluck('images')->flatten(1))
            ->filter()
            ->unique()
            ->values();

        $genders = $product->genders->pluck('name')->filter()->values();
        if ($genders->isEmpty() && filled($product->gender)) {
            $genders = collect([$product->gender]);
        }

        $styles = $product->styles->pluck('name')->filter()->values();
        if ($styles->isEmpty() && filled($product->style)) {
            $styles = collect([$product->style]);
        }

        $product->loadMissing(['brands.parent']);
        $brandModels = $product->brands;
        $primaryBrand = $brandModels->first();
        $brandMain = $primaryBrand?->mainName();
        $brandSub = $primaryBrand?->subName();
        $brandLogo = $primaryBrand?->logo_url ?: '';
        $brandLabel = $brandModels->map(function ($b) {
            $main = $b->mainName();
            $sub = $b->subName();

            return $sub ? $main.' · '.$sub : $main;
        })->filter()->unique()->values();

        $legacyBrand = self::realBrandLabel($product->brand);
        $displayBrand = $brandLabel->isNotEmpty() ? $brandLabel->join(', ') : $legacyBrand;
        $displayMain = $brandMain ?: $legacyBrand;

        return [
            'id' => $product->id,
            'sku' => $product->sku,
            'qr_code' => $product->qrCodeValue(),
            'slug' => $product->slug,
            'name' => $product->model_article ?: $product->name,
            'description' => $product->description,
            'price' => (float) $product->effective_price,
            'list_price' => (float) $product->price,
            'unit' => $product->unit ?: 'Pairs',
            'image' => $product->primary_image_url,
            'images' => $images->all(),
            'brand' => $displayBrand,
            'brand_main' => $displayMain,
            'brand_sub' => $brandSub,
            'brand_logo' => $brandLogo,
            'brands' => $brandModels->map(fn ($b) => [
                'id' => $b->id,
                'name' => $b->name,
                'slug' => $b->slug,
                'logo' => $b->logo_url,
                'parent_id' => $b->parent_id,
                'parent_name' => $b->parent?->name,
                'main_name' => $b->mainName(),
                'sub_name' => $b->subName(),
            ])->values()->all(),
            'category' => $product->category?->name,
            'category_slug' => $product->category?->slug,
            'gender' => $genders->first(),
            'style' => $styles->first(),
            'genders' => $genders->values()->all(),
            'styles' => $styles->values()->all(),
            'sizes' => $sizes->values()->all(),
            'colors' => $colors->values()->all(),
            'unavailable_colors' => $unavailableColors->values()->all(),
            'color_variants' => $colorVariants->all(),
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

    /** Ignore company/app name when used as a product brand placeholder. */
    public static function realBrandLabel(mixed $value): string
    {
        $label = trim((string) ($value ?? ''));
        if ($label === '') {
            return '';
        }
        if (preg_match('/^patel\s+shoe\s+line$/i', $label)) {
            return '';
        }

        return $label;
    }
}
