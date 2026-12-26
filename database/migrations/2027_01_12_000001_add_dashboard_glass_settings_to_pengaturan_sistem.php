<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            if (! Schema::hasColumn('pengaturan_sistem', 'dashboard_gaya_kaca')) {
                $table->boolean('dashboard_gaya_kaca')->default(true);
            }
            if (! Schema::hasColumn('pengaturan_sistem', 'dashboard_kaca_tingkat')) {
                $table->string('dashboard_kaca_tingkat', 10)->default('halus');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            $table->dropColumn(['dashboard_gaya_kaca', 'dashboard_kaca_tingkat']);
        });
    }
};
