<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catatan_perwalian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->foreignId('dosen_wali_id')->constrained('dosen')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('jenis', 32)->default('akademik');
            $table->string('judul');
            $table->text('isi');
            $table->string('status_tindak_lanjut', 24)->default('terbuka');
            $table->text('tindak_lanjut')->nullable();
            $table->text('catatan_pihak_terkait')->nullable();
            $table->boolean('is_pertemuan')->default(false);
            $table->boolean('mahasiswa_hadir')->nullable();
            $table->text('hasil_pertemuan')->nullable();
            $table->foreignId('dibuat_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dilihat_mahasiswa_at')->nullable();
            $table->text('tanggapan_mahasiswa')->nullable();
            $table->timestamp('tanggapan_at')->nullable();
            $table->timestamps();

            $table->index(['mahasiswa_id', 'status_tindak_lanjut']);
            $table->index(['dosen_wali_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catatan_perwalian');
    }
};
