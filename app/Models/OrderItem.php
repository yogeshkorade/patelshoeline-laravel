<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    public const APPROVAL_STATUSES = ['available', 'not_available'];

    public static function normalizeApprovalStatus(?string $status): string
    {
        $s = strtolower(trim((string) $status));
        if (in_array($s, ['available', 'approved'], true)) {
            return 'available';
        }
        if (in_array($s, ['not_available', 'unavailable', 'rejected', 'pending'], true)) {
            return $s === 'pending' ? 'available' : 'not_available';
        }

        return in_array($s, self::APPROVAL_STATUSES, true) ? $s : 'available';
    }

    protected $fillable = [
        'order_id', 'product_id', 'product_name', 'brand_name', 'size', 'color', 'quantity', 'price', 'total', 'approval_status',
    ];

    protected $appends = ['brand', 'brands'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getBrandAttribute(): ?string
    {
        $names = $this->brandNames();

        return $names->isEmpty() ? null : $names->implode(', ');
    }

    public function getBrandsAttribute(): array
    {
        return $this->brandNames()->all();
    }

    /**
     * Unique brand labels for this line (stored brand_name + product brands).
     */
    public function brandNames()
    {
        $names = collect();

        if (filled($this->attributes['brand_name'] ?? null)) {
            $names = $names->merge(preg_split('/\s*,\s*/', (string) $this->attributes['brand_name']) ?: []);
        }

        if ($this->relationLoaded('product') && $this->product) {
            $product = $this->product;
            if ($product->relationLoaded('brands')) {
                $names = $names->merge($product->brands->pluck('name')->filter());
            } else {
                $product->loadMissing('brands');
                $names = $names->merge($product->brands->pluck('name')->filter());
            }
            $legacy = \App\Support\CatalogProduct::realBrandLabel($product->brand);
            if ($legacy !== '') {
                $names = $names->merge(preg_split('/\s*,\s*/', $legacy) ?: []);
            }
        }

        // Prefer canonical casing: keep first seen label per case-insensitive key.
        $unique = [];
        foreach ($names as $name) {
            $label = \App\Support\CatalogProduct::realBrandLabel($name);
            if ($label === '') {
                continue;
            }
            $key = mb_strtolower($label);
            if (! array_key_exists($key, $unique)) {
                $unique[$key] = $label;
            }
        }

        return collect(array_values($unique));
    }

    public static function brandForProduct(Product $product): ?string
    {
        $product->loadMissing('brands');
        $names = $product->brands->pluck('name')->filter()->values();
        if ($names->isNotEmpty()) {
            return $names->join(', ');
        }

        $legacy = \App\Support\CatalogProduct::realBrandLabel($product->brand);

        return $legacy !== '' ? $legacy : null;
    }
}
