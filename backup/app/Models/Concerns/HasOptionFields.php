<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait HasOptionFields
{
    public static function bootHasOptionFields(): void
    {
        static::creating(function ($model) {
            if (empty($model->slug) && ! empty($model->name)) {
                $model->slug = Str::slug($model->name);
                $base = $model->slug;
                $i = 1;
                while (static::where('slug', $model->slug)->exists()) {
                    $model->slug = $base.'-'.$i++;
                }
            }
        });
    }
}
