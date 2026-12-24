<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswa_pindahan', function (Blueprint $table) {
            $table->id();

            // Data calon mahasiswa.
            $table->string('nama', 150);
            $table->string('nik', 30);
            $table->string('nisn', 30);
            $table->string('jenis_kelamin', 1);
            $table->date('tanggal_lahir');
            $table->string('no_hp', 30);
            $table->string('email', 100);
            $table->text('alamat');

            // Asal perguruan tinggi.
            $table->string('perguruan_tinggi_asal', 150);
            $table->string('prodi_asal', 150);
            $table->string('jenjang_asal', 20);
            $table->string('nim_asal', 50);
            $table->unsignedSmallInteger('semester_asal');
            $table->decimal('ipk_asal', 3, 2);
            $table->string('akreditasi_prodi_asal', 50)->nullable();

            // Tujuan pindah.
            $table->foreignId('prodi_id')->constrained('prodi')->restrictOnDelete();
            $table->unsignedSmallInteger('angkatan');
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademik')->restrictOnDelete();
            $table->text('alasan_pindah');

            // Berkas pendukung (path di disk unggahan: public/uploads/pindahan).
            $table->string('transkrip')->nullable();
            $table->string('surat_pindah')->nullable();
            $table->string('akreditasi')->nullable();

            // Proses pengajuan.
            $table->string('status', 20)->default('draft');
            $table->dateTime('diajukan_at')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->string('nomor_sk', 100)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('mahasiswa_id')->nullable()->constrained('mahasiswa')->nullOnDelete();

            $table->timestamps();

            $table->index(['status', 'prodi_id'], 'pindahan_status_prodi_idx');
            $table->index('tahun_akademik_id', 'pindahan_tahun_akademik_idx');
            $table->index('mahasiswa_id', 'pindahan_mahasiswa_idx');
            $table->index('nim_asal', 'pindahan_nim_asal_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa_pindahan');
    }
};
