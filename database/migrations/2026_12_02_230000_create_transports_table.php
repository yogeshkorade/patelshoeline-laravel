<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transports', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact')->nullable();
            $table->string('address', 500)->nullable();
            $table->string('vehicle_number')->nullable();
            $table->string('driver_name')->nullable();
            $table->string('driver_phone')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('name');
            $table->index('is_active');
        });

        // Seed from existing tracking rows (unique by transport name).
        if (Schema::hasTable('order_trackings')) {
            $rows = DB::table('order_trackings')
                ->whereNotNull('transport_name')
                ->where('transport_name', '!=', '')
                ->orderByDesc('id')
                ->get([
                    'transport_name',
                    'transport_contact',
                    'address',
                    'vehicle_number',
                    'driver_name',
                    'driver_phone',
                ]);

            $seen = [];
            foreach ($rows as $row) {
                $key = mb_strtolower(trim((string) $row->transport_name));
                if ($key === '' || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                DB::table('transports')->insert([
                    'name' => trim((string) $row->transport_name),
                    'contact' => $row->transport_contact,
                    'address' => $row->address,
                    'vehicle_number' => $row->vehicle_number,
                    'driver_name' => $row->driver_name,
                    'driver_phone' => $row->driver_phone,
                    'notes' => null,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transports');
    }
};
