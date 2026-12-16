<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_pmb', function (Blueprint $table) {
            $table->string('mode_kuota', 20)->default('standar')->after('bobot_tes');
            $table->unsignedSmallInteger('rasio_dosen_mahasiswa')->default(30)->after('mode_kuota');
            $table->unsignedSmallInteger('persen_cadangan')->default(20)->after('rasio_dosen_mahasiswa');
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_pmb', function (Blueprint $table) {
            $table->dropColumn(['mode_kuota', 'rasio_dosen_mahasiswa', 'persen_cadangan']);
        });
    }
};
