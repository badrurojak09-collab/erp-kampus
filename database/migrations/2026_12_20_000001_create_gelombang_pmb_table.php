<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gelombang_pmb', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->unsignedSmallInteger('tahun');
            $table->date('tanggal_buka');
            $table->date('tanggal_tutup');
            $table->unsignedSmallInteger('kuota');
            $table->unsignedSmallInteger('daya_tampung')->default(0);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gelombang_pmb');
    }
};
