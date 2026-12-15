<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_pmb', function (Blueprint $table) {
            $table->id();
            $table->decimal('bobot_rapor', 5, 2)->default(40);
            $table->decimal('bobot_tes', 5, 2)->default(60);
            $table->date('daftar_ulang_mulai')->nullable();
            $table->date('daftar_ulang_selesai')->nullable();
            $table->decimal('biaya_daftar_ulang', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_pmb');
    }
};
