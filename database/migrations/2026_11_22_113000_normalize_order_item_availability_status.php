<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('order_items', 'approval_status')) {
            return;
        }

        DB::table('order_items')->whereIn('approval_status', ['approved', 'pending', ''])->orWhereNull('approval_status')
            ->update(['approval_status' => 'available']);
        DB::table('order_items')->whereIn('approval_status', ['rejected', 'unavailable'])
            ->update(['approval_status' => 'not_available']);
    }

    public function down(): void
    {
        // no-op
    }
};
