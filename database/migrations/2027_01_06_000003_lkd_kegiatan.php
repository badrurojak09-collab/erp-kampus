<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('lkd_kegiatan')) {
            return;
        }

        Schema::create('lkd_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('dosen')->restrictOnDelete();
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademik')->restrictOnDelete();
            $table->enum('jenis', ['pendidikan', 'penelitian', 'pengabdian', 'penunjang']);
            $table->string('judul', 500);
            $table->string('peran', 150);
            $table->text('keterangan')->nullable();
            $table->decimal('jumlah_sks', 5, 2)->default(0);
            $table->enum('status_verifikasi', ['belum', 'memenuhi', 'tidak_memenuhi'])->default('belum');
            $table->text('catatan_asesor')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['dosen_id', 'tahun_akademik_id'], 'lkd_kegiatan_dosen_ta_idx');
            $table->index(['tahun_akademik_id', 'status_verifikasi'], 'lkd_kegiatan_ta_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lkd_kegiatan');
    }
};
