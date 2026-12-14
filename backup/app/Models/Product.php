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
        'price', 'sale_price', 'stock', 'image', 'video_url', 'gallery', 'sizes', 'colors',
        'is_featured', 'is_active',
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
        return $this->belongsToMany(Color::class, 'product_color');
    }

    public function sizeOptions(): BelongsToMany
    {
        return $this->belongsToMany(Size::class, 'product_size');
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
