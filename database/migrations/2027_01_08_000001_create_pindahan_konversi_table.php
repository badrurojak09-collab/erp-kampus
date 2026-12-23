<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pindahan_konversi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_pindahan_id')
                ->constrained('mahasiswa_pindahan')
                ->cascadeOnDelete();

            $table->string('mata_kuliah_asal', 150);
            $table->string('kode_mk_asal', 50)->nullable();
            $table->unsignedTinyInteger('sks_asal');
            $table->string('nilai_asal', 5)->nullable();
            $table->decimal('nilai_angka_asal', 5, 2)->nullable();

            $table->foreignId('mata_kuliah_id')
                ->nullable()
                ->constrained('mata_kuliah')
                ->restrictOnDelete();
            $table->unsignedTinyInteger('sks_diakui')->default(0);
            $table->string('nilai_huruf', 5)->nullable();
            $table->decimal('nilai_angka', 5, 2)->nullable();
            $table->text('keterangan')->nullable();

            $table->string('status', 20)->default('draft');
            $table->text('catatan_penolakan')->nullable();
            $table->foreignId('diputuskan_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->dateTime('diputuskan_at')->nullable();

            $table->timestamps();

            $table->index(['mahasiswa_pindahan_id', 'status'], 'pindahan_konversi_pengajuan_status_idx');
            $table->index('mata_kuliah_id', 'pindahan_konversi_mk_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pindahan_konversi');
    }
};
