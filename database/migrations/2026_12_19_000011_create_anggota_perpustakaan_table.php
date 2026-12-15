<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggota_perpustakaan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_anggota', 20)->unique();
            $table->enum('tipe', ['mahasiswa', 'dosen', 'pegawai']);
            $table->foreignId('mahasiswa_id')->nullable()->constrained('mahasiswa')->nullOnDelete();
            $table->foreignId('dosen_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawai')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->date('tanggal_daftar');
            $table->timestamps();

            $table->index(['tipe', 'mahasiswa_id']);
            $table->index(['tipe', 'dosen_id']);
            $table->index(['tipe', 'pegawai_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggota_perpustakaan');
    }
};
