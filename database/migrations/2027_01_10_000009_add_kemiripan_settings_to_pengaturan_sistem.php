<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            if (! Schema::hasColumn('pengaturan_sistem', 'ambang_kemiripan_tugas')) {
                $table->integer('ambang_kemiripan_tugas')->default(25);
            }
            if (! Schema::hasColumn('pengaturan_sistem', 'tampilkan_kemiripan_mahasiswa')) {
                $table->boolean('tampilkan_kemiripan_mahasiswa')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            $table->dropColumn(['ambang_kemiripan_tugas', 'tampilkan_kemiripan_mahasiswa']);
        });
    }
};
