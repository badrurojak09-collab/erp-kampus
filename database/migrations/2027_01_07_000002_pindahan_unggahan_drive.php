<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mahasiswa_pindahan')) {
            return;
        }
        Schema::table('mahasiswa_pindahan', function (Blueprint $table) {
            foreach (['transkrip', 'surat_pindah', 'akreditasi'] as $k) {
                if (! Schema::hasColumn('mahasiswa_pindahan', $k.'_drive_id')) {
                    $table->string($k.'_drive_id')->nullable();
                }
                if (! Schema::hasColumn('mahasiswa_pindahan', $k.'_penyimpanan')) {
                    $table->string($k.'_penyimpanan', 20)->default('lokal');
                }
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('mahasiswa_pindahan')) {
            return;
        }
        Schema::table('mahasiswa_pindahan', function (Blueprint $table) {
            foreach (['transkrip', 'surat_pindah', 'akreditasi'] as $k) {
                foreach ([$k.'_drive_id', $k.'_penyimpanan'] as $c) {
                    if (Schema::hasColumn('mahasiswa_pindahan', $c)) {
                        $table->dropColumn($c);
                    }
                }
            }
        });
    }
};
