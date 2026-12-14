<?php

namespace App\Models;

use App\Models\Concerns\HasOptionFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class OtherOption extends Model
{
    use HasOptionFields;

    protected $fillable = ['name', 'slug', 'code', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_other_option');
    }
}
