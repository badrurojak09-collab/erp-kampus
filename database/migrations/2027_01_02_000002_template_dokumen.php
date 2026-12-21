<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pengaturan_sistem')) {
            return;
        }

        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            if (! Schema::hasColumn('pengaturan_sistem', 'templat_surat')) {
                $table->string('templat_surat', 30)->nullable()->default('klasik_resmi');
            }
            if (! Schema::hasColumn('pengaturan_sistem', 'templat_keuangan')) {
                $table->string('templat_keuangan', 30)->nullable()->default('klasik_kotak');
            }
            if (! Schema::hasColumn('pengaturan_sistem', 'dokumen_tampilkan_logo')) {
                $table->boolean('dokumen_tampilkan_logo')->default(true);
            }
            if (! Schema::hasColumn('pengaturan_sistem', 'dokumen_warna_aksen')) {
                $table->string('dokumen_warna_aksen', 30)->nullable();
            }
            if (! Schema::hasColumn('pengaturan_sistem', 'dokumen_footer')) {
                $table->text('dokumen_footer')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pengaturan_sistem')) {
            return;
        }

        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            foreach (['templat_surat', 'templat_keuangan', 'dokumen_tampilkan_logo', 'dokumen_warna_aksen', 'dokumen_footer'] as $kolom) {
                if (Schema::hasColumn('pengaturan_sistem', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
