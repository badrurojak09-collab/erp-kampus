<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spmi_dokumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->foreignId('akreditasi_prodi_id')->nullable()->constrained('akreditasi_prodi')->nullOnDelete();
            $table->string('judul', 200);
            $table->string('jenis', 30)->default('kebijakan');
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->string('status', 20)->default('draf');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['prodi_id', 'tahun']);
            $table->index('status');
        });

        Schema::create('ami_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->foreignId('akreditasi_prodi_id')->nullable()->constrained('akreditasi_prodi')->nullOnDelete();
            $table->string('nama', 150);
            $table->unsignedSmallInteger('tahun');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('status', 20)->default('direncanakan');
            $table->string('auditor', 150)->nullable();
            $table->text('temuan')->nullable();
            $table->text('tindak_lanjut')->nullable();
            $table->timestamps();

            $table->index(['prodi_id', 'tahun']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ami_audit');
        Schema::dropIfExists('spmi_dokumen');
    }
};
