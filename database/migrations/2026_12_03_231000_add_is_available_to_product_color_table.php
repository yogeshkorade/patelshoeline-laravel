<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_color', function (Blueprint $table) {
            if (! Schema::hasColumn('product_color', 'is_available')) {
                $table->boolean('is_available')->default(true)->after('color_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_color', function (Blueprint $table) {
            if (Schema::hasColumn('product_color', 'is_available')) {
                $table->dropColumn('is_available');
            }
        });
    }
};
