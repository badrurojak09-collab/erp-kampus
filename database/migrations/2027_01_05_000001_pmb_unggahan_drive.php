<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pendaftaran_pmb')) {
            return;
        }

        Schema::table('pendaftaran_pmb', function (Blueprint $table) {
            foreach (['berkas_ijazah', 'berkas_rapor', 'berkas_foto'] as $kolom) {
                if (! Schema::hasColumn('pendaftaran_pmb', $kolom.'_drive_id')) {
                    $table->string($kolom.'_drive_id')->nullable();
                }
                if (! Schema::hasColumn('pendaftaran_pmb', $kolom.'_penyimpanan')) {
                    $table->string($kolom.'_penyimpanan', 20)->default('lokal');
                }
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pendaftaran_pmb')) {
            return;
        }

        Schema::table('pendaftaran_pmb', function (Blueprint $table) {
            foreach (['berkas_ijazah', 'berkas_rapor', 'berkas_foto'] as $kolom) {
                foreach ([$kolom.'_drive_id', $kolom.'_penyimpanan'] as $c) {
                    if (Schema::hasColumn('pendaftaran_pmb', $c)) {
                        $table->dropColumn($c);
                    }
                }
            }
        });
    }
};
