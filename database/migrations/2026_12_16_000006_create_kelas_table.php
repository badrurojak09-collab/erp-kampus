<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->restrictOnDelete();
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademik')->restrictOnDelete();
            $table->foreignId('dosen_id')->constrained('dosen')->restrictOnDelete();
            $table->string('kode_kelas', 5);
            $table->string('ruang', 50);
            $table->enum('hari', ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedSmallInteger('kapasitas');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['mata_kuliah_id', 'tahun_akademik_id', 'kode_kelas']);
            $table->index(['tahun_akademik_id', 'hari', 'jam_mulai']);
            $table->index(['dosen_id', 'hari']);
            $table->index(['ruang', 'hari']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
