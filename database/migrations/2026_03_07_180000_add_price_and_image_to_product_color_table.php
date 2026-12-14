<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_color', function (Blueprint $table) {
            if (! Schema::hasColumn('product_color', 'price')) {
                $table->decimal('price', 12, 2)->nullable()->after('is_available');
            }
            if (! Schema::hasColumn('product_color', 'image_path')) {
                $table->string('image_path')->nullable()->after('price');
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_color', function (Blueprint $table) {
            if (Schema::hasColumn('product_color', 'image_path')) {
                $table->dropColumn('image_path');
            }
            if (Schema::hasColumn('product_color', 'price')) {
                $table->dropColumn('price');
            }
        });
    }
};
