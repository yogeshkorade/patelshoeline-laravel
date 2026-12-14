<?php

namespace App\Models;

use App\Models\Concerns\HasOptionFields;
use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    use HasOptionFields;

    protected $fillable = [
        'name',
        'slug',
        'code',
        'sort_order',
        'is_active',
        'parent_id',
        'logo_path',
    ];

    protected $appends = ['logo_url', 'parent_name'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'parent_id' => 'integer',
        ];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_brand');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function getLogoUrlAttribute(): string
    {
        $path = $this->logo_path ?: $this->parent?->logo_path;

        return MediaUrl::to($path);
    }

    public function getParentNameAttribute(): ?string
    {
        return $this->parent?->name;
    }

    public function mainName(): string
    {
        return $this->parent?->name ?: $this->name;
    }

    public function subName(): ?string
    {
        return $this->parent_id ? $this->name : null;
    }

    /** Self + active children ids (for catalog filters). */
    public function filterIds(): array
    {
        $ids = [(int) $this->id];
        if (! $this->parent_id) {
            $childIds = $this->children()->where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
            $ids = array_values(array_unique(array_merge($ids, $childIds)));
        }

        return $ids;
    }
}
