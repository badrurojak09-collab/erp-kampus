<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendaftaran_pmb', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pendaftaran', 40)->unique();
            $table->unsignedInteger('nomor_urut');
            $table->foreignId('gelombang_id')->constrained('gelombang_pmb')->restrictOnDelete();
            $table->foreignId('jalur_id')->constrained('jalur_pmb')->restrictOnDelete();
            $table->foreignId('prodi_pilihan_1_id')->constrained('prodi')->restrictOnDelete();
            $table->foreignId('prodi_pilihan_2_id')->nullable()->constrained('prodi')->nullOnDelete();

            $table->string('nama', 100);
            $table->string('nik', 16);
            $table->string('nisn', 10)->nullable();
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->date('tanggal_lahir');
            $table->string('asal_sekolah', 150);
            $table->string('jurusan_sekolah', 100)->nullable();
            $table->string('kota', 100)->nullable();
            $table->string('nama_orang_tua', 100);
            $table->string('kontak_orang_tua', 30);
            $table->text('alamat');
            $table->string('email', 100);
            $table->string('telepon', 20);

            $table->string('berkas_ijazah', 255)->nullable();
            $table->string('berkas_rapor', 255)->nullable();
            $table->string('berkas_foto', 255)->nullable();

            $table->enum('status', [
                'baru',
                'terverifikasi',
                'lulus',
                'cadangan',
                'tidak_lulus',
                'daftar_ulang',
                'gugur',
            ])->default('baru');

            $table->decimal('skor_rapor', 5, 2)->nullable();
            $table->decimal('skor_tes', 5, 2)->nullable();
            $table->decimal('skor_akhir', 6, 2)->nullable();
            $table->unsignedInteger('peringkat')->nullable();

            $table->date('tanggal_daftar_ulang')->nullable();
            $table->decimal('biaya_daftar_ulang', 12, 2)->default(0);
            $table->enum('status_pembayaran', ['belum', 'lunas'])->default('belum');
            $table->string('nim', 20)->nullable();
            $table->foreignId('mahasiswa_id')->nullable()->constrained('mahasiswa')->nullOnDelete();
            $table->foreignId('diverifikasi_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->unique(['gelombang_id', 'nomor_urut']);
            $table->index(['gelombang_id', 'prodi_pilihan_1_id', 'peringkat']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendaftaran_pmb');
    }
};
