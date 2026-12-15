<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aset', function (Blueprint $table) {
            $table->string('penanggung_jawab', 100)->nullable()->after('lokasi');
        });

        Schema::table('mutasi_aset', function (Blueprint $table) {
            $table->string('penanggung_jawab_asal', 100)->nullable()->after('lokasi_asal');
            $table->string('penanggung_jawab_tujuan', 100)->nullable()->after('lokasi_tujuan');
        });
    }

    public function down(): void
    {
        Schema::table('mutasi_aset', function (Blueprint $table) {
            $table->dropColumn(['penanggung_jawab_asal', 'penanggung_jawab_tujuan']);
        });

        Schema::table('aset', function (Blueprint $table) {
            $table->dropColumn('penanggung_jawab');
        });
    }
};
