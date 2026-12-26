<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kuis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->string('judul');
            $table->text('petunjuk')->nullable();
            $table->timestamp('mulai_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->unsignedSmallInteger('durasi_menit')->nullable();
            $table->unsignedSmallInteger('max_percobaan')->default(1);
            $table->boolean('acak_soal')->default(false);
            $table->boolean('acak_pilihan')->default(false);
            $table->boolean('tampilkan_nilai')->default(true);
            $table->unsignedSmallInteger('nilai_lulus')->nullable();
            $table->string('status', 16)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['kelas_id', 'status', 'mulai_at', 'selesai_at']);
        });

        Schema::create('kuis_soal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kuis_id')->constrained('kuis')->cascadeOnDelete();
            $table->string('jenis', 16);
            $table->text('pertanyaan');
            $table->unsignedSmallInteger('bobot')->default(1);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('kuis_pilihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('soal_id')->constrained('kuis_soal')->cascadeOnDelete();
            $table->text('teks');
            $table->boolean('benar')->default(false);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('kuis_percobaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kuis_id')->constrained('kuis')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->timestamp('mulai_at');
            $table->timestamp('batas_at');
            $table->timestamp('selesai_at')->nullable();
            $table->json('urutan_soal')->nullable();
            $table->json('urutan_pilihan')->nullable();
            $table->decimal('nilai', 5, 1)->nullable();
            $table->boolean('lulus')->nullable();
            $table->string('status', 16)->default('sedang');
            $table->timestamps();

            $table->index(['kuis_id', 'mahasiswa_id', 'status']);
        });

        Schema::create('kuis_jawaban', function (Blueprint $table) {
            $table->id();
            $table->foreignId('percobaan_id')->constrained('kuis_percobaan')->cascadeOnDelete();
            $table->foreignId('soal_id')->constrained('kuis_soal')->cascadeOnDelete();
            $table->foreignId('pilihan_id')->nullable()->constrained('kuis_pilihan')->nullOnDelete();
            $table->text('jawaban')->nullable();
            $table->boolean('benar')->nullable();
            $table->timestamp('dijawab_at')->nullable();
            $table->timestamps();

            $table->unique(['percobaan_id', 'soal_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kuis_jawaban');
        Schema::dropIfExists('kuis_percobaan');
        Schema::dropIfExists('kuis_pilihan');
        Schema::dropIfExists('kuis_soal');
        Schema::dropIfExists('kuis');
    }
};
