<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('user_type')->default('individual')->after('role'); // individual|shop
            $table->string('shop_name')->nullable()->after('phone');
            $table->string('gst_number')->nullable()->after('shop_name');
            $table->string('city')->nullable()->after('gst_number');
            $table->string('state')->nullable()->after('city');
            $table->text('address')->nullable()->after('state');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('customer_type')->default('individual')->after('user_id'); // individual|shop
            $table->string('shop_name')->nullable()->after('customer_phone');
            $table->string('gst_number')->nullable()->after('shop_name');
            $table->string('city')->nullable()->after('gst_number');
            $table->string('state')->nullable()->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['user_type', 'shop_name', 'gst_number', 'city', 'state', 'address']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['customer_type', 'shop_name', 'gst_number', 'city', 'state']);
        });
    }
};
