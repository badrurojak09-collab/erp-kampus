<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftaran_pmb', function (Blueprint $table) {
            $table->string('kode_daftar_ulang', 30)->nullable()->after('status');
        });

        Schema::table('pendaftaran_pmb', function (Blueprint $table) {
            $table->unique('kode_daftar_ulang');
        });
    }

    public function down(): void
    {
        Schema::table('pendaftaran_pmb', function (Blueprint $table) {
            $table->dropUnique(['kode_daftar_ulang']);
            $table->dropColumn('kode_daftar_ulang');
        });
    }
};
