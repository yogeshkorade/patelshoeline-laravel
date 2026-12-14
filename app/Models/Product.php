<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'model_article', 'name', 'slug', 'sku', 'description', 'brand', 'gender', 'style',
        'price', 'sale_price', 'stock', 'unit', 'image', 'video_url', 'gallery', 'sizes', 'colors',
        'is_featured', 'is_active', 'color_not_available',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'gallery' => 'array',
            'sizes' => 'array',
            'colors' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'color_not_available' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            if ($product->model_article && empty($product->name)) {
                $product->name = $product->model_article;
            }
            if (empty($product->slug) && $product->model_article) {
                $product->slug = Str::slug($product->model_article).'-'.Str::lower(Str::random(4));
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'product_category');
    }

    public function genders(): BelongsToMany
    {
        return $this->belongsToMany(Gender::class, 'product_gender');
    }

    public function styles(): BelongsToMany
    {
        return $this->belongsToMany(Style::class, 'product_style');
    }

    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class, 'product_brand');
    }

    public function colorOptions(): BelongsToMany
    {
        return $this->belongsToMany(Color::class, 'product_color')
            ->withPivot(['is_available', 'price', 'image_path'])
            ->withCasts([
                'is_available' => 'boolean',
                'price' => 'decimal:2',
            ]);
    }

    /** Resolve unit price for a color name; falls back to product price. */
    public function priceForColor(?string $colorName): float
    {
        $base = (float) $this->effective_price;
        $colorName = trim((string) $colorName);
        if ($colorName === '') {
            return $base;
        }

        $this->loadMissing('colorOptions');
        $match = $this->colorOptions->first(
            fn ($color) => strcasecmp(trim((string) $color->name), $colorName) === 0
        );
        if (! $match) {
            return $base;
        }

        $pivotPrice = $match->pivot->price ?? null;
        if ($pivotPrice === null || $pivotPrice === '') {
            return $base;
        }

        return (float) $pivotPrice;
    }

    /** Color-specific image URL, or null to use product gallery. */
    public function imageUrlForColor(?string $colorName): ?string
    {
        $colorName = trim((string) $colorName);
        if ($colorName === '') {
            return null;
        }

        $this->loadMissing('colorOptions');
        $match = $this->colorOptions->first(
            fn ($color) => strcasecmp(trim((string) $color->name), $colorName) === 0
        );
        $path = trim((string) ($match?->pivot?->image_path ?? ''));
        if ($path === '') {
            return null;
        }

        return \App\Support\MediaUrl::to($path) ?: null;
    }

    public function isColorAvailable($color): bool
    {
        $value = $color->pivot->is_available ?? true;
        if (is_bool($value)) {
            return $value;
        }
        if (is_numeric($value)) {
            return (int) $value === 1;
        }

        return ! in_array(strtolower(trim((string) $value)), ['0', 'false', 'no', 'off', ''], true);
    }

    public function availableColorNames()
    {
        $this->loadMissing('colorOptions');

        return $this->colorOptions
            ->filter(fn ($color) => $this->isColorAvailable($color))
            ->pluck('name')
            ->filter()
            ->values();
    }

    public function unavailableColorNames()
    {
        $this->loadMissing('colorOptions');

        return $this->colorOptions
            ->filter(fn ($color) => ! $this->isColorAvailable($color))
            ->pluck('name')
            ->filter()
            ->values();
    }

    public function sizeOptions(): BelongsToMany
    {
        return $this->belongsToMany(Size::class, 'product_size');
    }

    /** Normalized signature for a set of size names so comparison is order/case-insensitive. */
    public static function normalizedSizeSignature(array $sizeNames): string
    {
        $normalized = collect($sizeNames)
            ->map(fn ($s) => mb_strtolower(trim((string) $s)))
            ->filter(fn ($s) => $s !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();

        return implode('|', $normalized);
    }

    /** Size names attached to this product (pivot preferred, falls back to legacy JSON column). */
    public function sizeNamesList(): array
    {
        $this->loadMissing('sizeOptions');
        $names = $this->sizeOptions->pluck('name')->filter()->values()->all();
        if (! empty($names)) {
            return $names;
        }

        return is_array($this->sizes) ? array_values(array_filter($this->sizes, fn ($s) => trim((string) $s) !== '')) : [];
    }

    public function sizeSignature(): string
    {
        return static::normalizedSizeSignature($this->sizeNamesList());
    }

    /** Find an existing product matching both model_article and exact size set. */
    public static function findByArticleAndSizes(string $article, array $sizeNames, ?int $ignoreId = null): ?self
    {
        $articleKey = mb_strtolower(trim($article));
        if ($articleKey === '') {
            return null;
        }

        $targetSig = static::normalizedSizeSignature($sizeNames);

        $candidates = static::query()
            ->with('sizeOptions:id,name')
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->whereRaw('LOWER(TRIM(model_article)) = ?', [$articleKey])
            ->get();

        return $candidates->first(fn (self $p) => $p->sizeSignature() === $targetSig);
    }

    public function otherOptions(): BelongsToMany
    {
        return $this->belongsToMany(OtherOption::class, 'product_other_option');
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProductMedia::class)->orderBy('sort_order');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductMedia::class)->where('type', 'image')->orderBy('sort_order');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(ProductMedia::class)->where('type', 'video')->orderBy('sort_order');
    }

    public function getEffectivePriceAttribute(): float
    {
        return (float) ($this->sale_price ?? $this->price);
    }

    /**
     * Auto QR/SKU base: articleName-Colors-Sizes-MRP 123 (size before price).
     */
    public function autoSkuBase(): string
    {
        $this->loadMissing(['colorOptions', 'sizeOptions']);

        $article = trim((string) ($this->model_article ?: $this->name ?: 'Product'));
        $colors = $this->availableColorNames()->implode(',');
        if ($colors === '') {
            $colors = $this->colorOptions->pluck('name')->filter()->implode(',');
        }
        $sizes = $this->sizeOptions->pluck('name')->filter()->implode(',');
        if ($sizes === '') {
            $legacySizes = $this->sizes;
            if (is_array($legacySizes)) {
                $sizes = collect($legacySizes)->filter()->implode(',');
            }
        }
        $mrp = (int) round((float) ($this->price ?: $this->sale_price ?: 0));

        $parts = [$article];
        if ($colors !== '') {
            $parts[] = $colors;
        }
        if ($sizes !== '') {
            $parts[] = $sizes;
        }
        $parts[] = 'MRP '.$mrp;

        return implode('-', $parts);
    }

    /**
     * QR payload: SKU when set, otherwise auto article-Colors-(MRP).
     */
    public function qrCodeValue(): string
    {
        $sku = trim((string) ($this->sku ?? ''));
        if ($sku !== '') {
            return $sku;
        }

        return $this->autoSkuBase();
    }

    /**
     * Persist a unique SKU when the product was saved without one (matches QR logic).
     */
    public function ensureSkuAssigned(): void
    {
        if (trim((string) ($this->sku ?? '')) !== '') {
            return;
        }

        $base = $this->autoSkuBase();
        $sku = $base;
        $n = 0;

        while (
            static::query()
                ->when($this->id, fn ($q) => $q->where('id', '!=', $this->id))
                ->where('sku', $sku)
                ->exists()
        ) {
            $n++;
            $tag = $this->id ? '#'.$this->id : Str::lower(Str::random(4));
            $sku = $base.'-'.$tag.($n > 1 ? '-'.$n : '');
        }

        $this->forceFill(['sku' => $sku])->saveQuietly();
    }

    public function getQrCodeAttribute(): string
    {
        return $this->qrCodeValue();
    }

    public function getPrimaryImageUrlAttribute(): ?string
    {
        $primary = $this->images->firstWhere('is_primary', true) ?? $this->images->first();
        if ($primary) {
            return $primary->url;
        }
        if ($this->image) {
            return \App\Support\MediaUrl::to($this->image) ?: null;
        }

        return null;
    }
}
