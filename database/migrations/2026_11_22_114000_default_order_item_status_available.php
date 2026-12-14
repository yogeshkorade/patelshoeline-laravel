<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('order_items', 'approval_status')) {
            return;
        }

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('approval_status', 20)->default('available')->change();
        });
    }

    public function down(): void
    {
        if (! Schema::hasColumn('order_items', 'approval_status')) {
            return;
        }

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('approval_status', 20)->default('pending')->change();
        });
    }
};
