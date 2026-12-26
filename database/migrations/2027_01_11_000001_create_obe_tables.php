<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('obe_profil_lulusan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->string('kode', 30);
            $table->string('nama', 200);
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            $table->unique(['prodi_id', 'kode']);
        });

        Schema::create('obe_cpl', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->foreignId('kurikulum_id')->nullable()->constrained('kurikulum')->nullOnDelete();
            $table->string('kode', 30);
            $table->string('kategori', 40);
            $table->text('deskripsi');
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            $table->unique(['prodi_id', 'kode']);
        });

        Schema::create('obe_cpl_mata_kuliah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cpl_id')->constrained('obe_cpl')->cascadeOnDelete();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->decimal('bobot', 5, 2)->nullable();
            $table->timestamps();
            $table->unique(['cpl_id', 'mata_kuliah_id']);
        });

        Schema::create('obe_cpmk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mata_kuliah_id')->constrained('mata_kuliah')->cascadeOnDelete();
            $table->string('kode', 30);
            $table->text('deskripsi');
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            $table->unique(['mata_kuliah_id', 'kode']);
        });

        Schema::create('obe_cpmk_cpl', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cpmk_id')->constrained('obe_cpmk')->cascadeOnDelete();
            $table->foreignId('cpl_id')->constrained('obe_cpl')->cascadeOnDelete();
            $table->decimal('bobot', 5, 2)->nullable();
            $table->timestamps();
            $table->unique(['cpmk_id', 'cpl_id']);
        });

        Schema::create('obe_sub_cpmk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cpmk_id')->constrained('obe_cpmk')->cascadeOnDelete();
            $table->string('kode', 30);
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            $table->unique(['cpmk_id', 'kode']);
        });

        Schema::create('obe_indikator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_cpmk_id')->constrained('obe_sub_cpmk')->cascadeOnDelete();
            $table->string('kode', 30);
            $table->text('deskripsi')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
            $table->unique(['sub_cpmk_id', 'kode']);
        });

        Schema::create('obe_rps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->foreignId('mata_kuliah_id')->nullable()->constrained('mata_kuliah')->nullOnDelete();
            $table->foreignId('tahun_akademik_id')->nullable()->constrained('tahun_akademik')->nullOnDelete();
            $table->foreignId('dosen_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->string('judul', 200)->nullable();
            $table->text('deskripsi')->nullable();
            $table->text('referensi')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('obe_rps_pertemuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rps_id')->constrained('obe_rps')->cascadeOnDelete();
            $table->unsignedTinyInteger('minggu');
            $table->foreignId('sub_cpmk_id')->nullable()->constrained('obe_sub_cpmk')->nullOnDelete();
            $table->foreignId('indikator_id')->nullable()->constrained('obe_indikator')->nullOnDelete();
            $table->text('materi');
            $table->string('metode', 150)->nullable();
            $table->string('bentuk_penilaian', 150)->nullable();
            $table->decimal('bobot', 5, 2)->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('komponen_nilai_cpmk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('komponen_nilai_id')->constrained('komponen_nilai')->cascadeOnDelete();
            $table->foreignId('cpmk_id')->constrained('obe_cpmk')->cascadeOnDelete();
            $table->decimal('bobot', 5, 2)->default(0);
            $table->timestamps();
            $table->unique(['komponen_nilai_id', 'cpmk_id']);
        });

        Schema::create('obe_capaian_cpmk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('cpmk_id')->constrained('obe_cpmk')->cascadeOnDelete();
            $table->decimal('nilai', 5, 2)->default(0);
            $table->string('skala', 5)->nullable();
            $table->timestamps();
            $table->unique(['kelas_id', 'mahasiswa_id', 'cpmk_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('obe_capaian_cpmk');
        Schema::dropIfExists('komponen_nilai_cpmk');
        Schema::dropIfExists('obe_rps_pertemuan');
        Schema::dropIfExists('obe_rps');
        Schema::dropIfExists('obe_indikator');
        Schema::dropIfExists('obe_sub_cpmk');
        Schema::dropIfExists('obe_cpmk_cpl');
        Schema::dropIfExists('obe_cpmk');
        Schema::dropIfExists('obe_cpl_mata_kuliah');
        Schema::dropIfExists('obe_cpl');
        Schema::dropIfExists('obe_profil_lulusan');
    }
};
