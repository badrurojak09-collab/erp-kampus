<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif_tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_tagihan_id')->constrained('jenis_tagihan')->cascadeOnDelete();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->cascadeOnDelete();
            $table->unsignedSmallInteger('angkatan')->nullable();
            $table->foreignId('mahasiswa_id')->nullable()->constrained('mahasiswa')->cascadeOnDelete();
            $table->decimal('nominal', 12, 2);
            $table->timestamps();

            $table->index(['jenis_tagihan_id', 'prodi_id', 'angkatan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_tagihan');
    }
};
