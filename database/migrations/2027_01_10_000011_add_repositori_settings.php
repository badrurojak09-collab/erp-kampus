<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            if (! Schema::hasColumn('pengaturan_sistem', 'repositori_ukuran_maks_mb')) {
                $table->integer('repositori_ukuran_maks_mb')->default(30);
            }
            if (! Schema::hasColumn('pengaturan_sistem', 'repositori_publik_beranda')) {
                $table->boolean('repositori_publik_beranda')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            $table->dropColumn(['repositori_ukuran_maks_mb', 'repositori_publik_beranda']);
        });
    }
};
