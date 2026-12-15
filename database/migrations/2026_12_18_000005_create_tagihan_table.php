<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $table->foreignId('jenis_tagihan_id')->constrained('jenis_tagihan')->restrictOnDelete();
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademik')->restrictOnDelete();
            $table->foreignId('beasiswa_id')->nullable()->constrained('beasiswa')->nullOnDelete();
            $table->decimal('nominal', 12, 2);
            $table->decimal('potongan', 12, 2)->default(0);
            $table->date('jatuh_tempo');
            $table->enum('status', ['belum_bayar', 'sebagian', 'lunas'])->default('belum_bayar');
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Satu tagihan per mahasiswa, jenis, dan periode (tahun akademik + semester).
            $table->unique(['mahasiswa_id', 'jenis_tagihan_id', 'tahun_akademik_id']);
            $table->index(['status', 'jatuh_tempo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan');
    }
};
