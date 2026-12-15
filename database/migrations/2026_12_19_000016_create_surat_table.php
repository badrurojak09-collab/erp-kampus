<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surat', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['masuk', 'keluar']);
            $table->string('kode_surat', 10)->nullable();
            $table->unsignedInteger('nomor_urut')->nullable();
            $table->string('nomor_surat', 100)->unique();
            $table->unsignedSmallInteger('tahun');
            $table->date('tanggal');
            $table->string('pengirim', 150)->nullable();
            $table->string('tujuan', 150)->nullable();
            $table->string('perihal', 200);
            $table->enum('sifat', ['biasa', 'penting', 'rahasia'])->default('biasa');
            $table->string('lampiran', 150)->nullable();
            $table->enum('status', ['baru', 'diproses', 'selesai'])->default('baru');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['jenis', 'kode_surat', 'tahun', 'nomor_urut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('surat');
    }
};
