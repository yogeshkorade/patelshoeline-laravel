<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['genders', 'styles', 'brands', 'colors', 'sizes', 'other_options'] as $table) {
            Schema::create($table, function (Blueprint $blueprint) {
                $blueprint->id();
                $blueprint->string('name');
                $blueprint->string('slug')->unique();
                $blueprint->string('code')->nullable();
                $blueprint->unsignedInteger('sort_order')->default(0);
                $blueprint->boolean('is_active')->default(true);
                $blueprint->timestamps();
            });
        }

        Schema::create('product_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->unique(['product_id', 'category_id']);
        });
        Schema::create('product_gender', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gender_id')->constrained()->cascadeOnDelete();
            $table->unique(['product_id', 'gender_id']);
        });
        Schema::create('product_style', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('style_id')->constrained()->cascadeOnDelete();
            $table->unique(['product_id', 'style_id']);
        });
        Schema::create('product_brand', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->unique(['product_id', 'brand_id']);
        });
        Schema::create('product_color', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('color_id')->constrained()->cascadeOnDelete();
            $table->unique(['product_id', 'color_id']);
        });
        Schema::create('product_size', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('size_id')->constrained()->cascadeOnDelete();
            $table->unique(['product_id', 'size_id']);
        });
        Schema::create('product_other_option', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('other_option_id')->constrained('other_options')->cascadeOnDelete();
            $table->unique(['product_id', 'other_option_id'], 'product_other_unique');
        });

        Schema::create('product_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('type')->default('image'); // image|video
            $table->string('path');
            $table->string('original_name')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('model_article')->nullable()->after('id');
            $table->string('video_url')->nullable();
        });

        if (Schema::hasColumn('products', 'name')) {
            \Illuminate\Support\Facades\DB::table('products')->orderBy('id')->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    \Illuminate\Support\Facades\DB::table('products')->where('id', $row->id)->update([
                        'model_article' => $row->name,
                    ]);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_media');
        Schema::dropIfExists('product_other_option');
        Schema::dropIfExists('product_size');
        Schema::dropIfExists('product_color');
        Schema::dropIfExists('product_brand');
        Schema::dropIfExists('product_style');
        Schema::dropIfExists('product_gender');
        Schema::dropIfExists('product_category');
        Schema::dropIfExists('other_options');
        Schema::dropIfExists('sizes');
        Schema::dropIfExists('colors');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('styles');
        Schema::dropIfExists('genders');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['model_article', 'video_url']);
        });
    }
};
