<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cek_kemiripan', function (Blueprint $table) {
            $table->id();
            $table->string('jenis_dokumen', 24);
            $table->unsignedBigInteger('dokumen_id');
            $table->longText('isi_teks')->nullable();
            $table->unsignedInteger('jumlah_kata')->nullable();
            $table->string('status_ekstraksi', 24)->default('belum');
            $table->text('pesan_galat')->nullable();
            $table->float('persentase')->nullable();
            $table->unsignedInteger('jumlah_kata_mirip')->nullable();
            $table->json('sumber')->nullable();
            $table->foreignId('dibuat_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['jenis_dokumen', 'dokumen_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cek_kemiripan');
    }
};
