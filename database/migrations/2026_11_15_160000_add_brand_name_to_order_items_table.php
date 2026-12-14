<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (! Schema::hasColumn('order_items', 'brand_name')) {
                $table->string('brand_name')->nullable()->after('product_name');
            }
        });

        // Backfill from product brands / brand column for existing lines.
        $items = DB::table('order_items')->whereNull('brand_name')->whereNotNull('product_id')->get(['id', 'product_id']);
        foreach ($items as $item) {
            $names = DB::table('product_brand')
                ->join('brands', 'brands.id', '=', 'product_brand.brand_id')
                ->where('product_brand.product_id', $item->product_id)
                ->orderBy('brands.sort_order')
                ->pluck('brands.name')
                ->filter()
                ->values();

            $brand = $names->isNotEmpty()
                ? $names->implode(', ')
                : DB::table('products')->where('id', $item->product_id)->value('brand');

            if ($brand) {
                DB::table('order_items')->where('id', $item->id)->update(['brand_name' => $brand]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'brand_name')) {
                $table->dropColumn('brand_name');
            }
        });
    }
};
