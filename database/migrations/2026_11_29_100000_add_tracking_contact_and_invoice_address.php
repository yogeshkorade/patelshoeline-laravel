<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_trackings', function (Blueprint $table) {
            if (! Schema::hasColumn('order_trackings', 'transport_contact')) {
                $table->string('transport_contact')->nullable()->after('transport_name');
            }
        });

        Schema::table('invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('invoices', 'customer_name')) {
                $table->string('customer_name')->nullable()->after('title');
            }
            if (! Schema::hasColumn('invoices', 'address')) {
                $table->text('address')->nullable()->after('customer_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_trackings', function (Blueprint $table) {
            if (Schema::hasColumn('order_trackings', 'transport_contact')) {
                $table->dropColumn('transport_contact');
            }
        });

        Schema::table('invoices', function (Blueprint $table) {
            foreach (['customer_name', 'address'] as $col) {
                if (Schema::hasColumn('invoices', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
