<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repositori_karya', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->nullable()->constrained('mahasiswa')->nullOnDelete();
            $table->foreignId('skripsi_id')->nullable()->constrained('skripsi')->nullOnDelete();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->foreignId('tahun_akademik_id')->nullable()->constrained('tahun_akademik')->nullOnDelete();
            $table->string('jenis_karya', 40)->default('skripsi');
            $table->string('judul');
            $table->longText('abstrak')->nullable();
            $table->string('kata_kunci')->nullable();
            $table->string('bahasa', 10)->default('id');
            $table->foreignId('pembimbing1_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->foreignId('pembimbing2_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->unsignedSmallInteger('tahun_terbit')->nullable();
            $table->string('sumber_file', 20)->default('unggah');
            $table->string('file_penyimpanan', 20)->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_drive_id')->nullable();
            $table->string('file_nama')->nullable();
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_ukuran')->nullable();
            $table->text('link_url')->nullable();
            $table->string('link_file_id')->nullable();
            $table->string('link_jenis', 20)->nullable();
            $table->string('status', 24)->default('draft');
            $table->text('catatan_verifikasi')->nullable();
            $table->foreignId('diunggah_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diverifikasi_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->string('akses', 20)->default('internal');
            $table->date('embargo_sampai')->nullable();
            $table->string('token_verifikasi', 64)->nullable()->unique();
            $table->unsignedBigInteger('jumlah_dilihat')->default(0);
            $table->unsignedBigInteger('jumlah_unduhan')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repositori_karya');
    }
};
