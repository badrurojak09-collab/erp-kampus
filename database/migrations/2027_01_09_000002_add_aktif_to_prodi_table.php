<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prodi', function (Blueprint $table) {
            $table->boolean('aktif')->default(false)->after('jenjang');
        });

        // Program studi yang sudah ada tetap aktif; prodi baru wajib diaktifkan manual.
        DB::table('prodi')->update(['aktif' => true]);
    }

    public function down(): void
    {
        Schema::table('prodi', function (Blueprint $table) {
            $table->dropColumn('aktif');
        });
    }
};
