<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bkd_kegiatan')) {
            return;
        }

        Schema::create('bkd_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('dosen')->restrictOnDelete();
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademik')->restrictOnDelete();
            $table->enum('jenis', ['penelitian', 'pengabdian', 'penunjang']);
            $table->string('judul', 500);
            $table->string('peran', 150);
            $table->text('keterangan')->nullable();
            $table->decimal('jumlah_sks', 5, 2)->default(0);
            $table->string('file_bukti')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['dosen_id', 'tahun_akademik_id'], 'bkd_kegiatan_dosen_ta_idx');
            $table->index(['tahun_akademik_id', 'jenis'], 'bkd_kegiatan_ta_jenis_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bkd_kegiatan');
    }
};
