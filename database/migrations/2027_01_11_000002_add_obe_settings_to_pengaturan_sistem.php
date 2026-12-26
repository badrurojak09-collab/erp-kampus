<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            if (! Schema::hasColumn('pengaturan_sistem', 'obe_ambang_ketercapaian')) {
                $table->integer('obe_ambang_ketercapaian')->default(60);
            }
            if (! Schema::hasColumn('pengaturan_sistem', 'obe_tampilkan_capaian_mahasiswa')) {
                $table->boolean('obe_tampilkan_capaian_mahasiswa')->default(false);
            }
            if (! Schema::hasColumn('pengaturan_sistem', 'obe_nilai_a_min')) {
                $table->integer('obe_nilai_a_min')->default(85);
            }
            if (! Schema::hasColumn('pengaturan_sistem', 'obe_nilai_b_min')) {
                $table->integer('obe_nilai_b_min')->default(75);
            }
            if (! Schema::hasColumn('pengaturan_sistem', 'obe_nilai_c_min')) {
                $table->integer('obe_nilai_c_min')->default(60);
            }
            if (! Schema::hasColumn('pengaturan_sistem', 'obe_nilai_d_min')) {
                $table->integer('obe_nilai_d_min')->default(50);
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            $table->dropColumn([
                'obe_ambang_ketercapaian',
                'obe_tampilkan_capaian_mahasiswa',
                'obe_nilai_a_min',
                'obe_nilai_b_min',
                'obe_nilai_c_min',
                'obe_nilai_d_min',
            ]);
        });
    }
};
