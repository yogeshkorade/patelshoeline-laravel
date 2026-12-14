<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            if (! Schema::hasColumn('brands', 'parent_id')) {
                $table->foreignId('parent_id')->nullable()->after('id')->constrained('brands')->nullOnDelete();
            }
            if (! Schema::hasColumn('brands', 'logo_path')) {
                $table->string('logo_path')->nullable()->after('code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            if (Schema::hasColumn('brands', 'parent_id')) {
                $table->dropConstrainedForeignId('parent_id');
            }
            if (Schema::hasColumn('brands', 'logo_path')) {
                $table->dropColumn('logo_path');
            }
        });
    }
};
