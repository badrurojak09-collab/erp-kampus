<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->timestamp('tenggat_at')->nullable();
            $table->string('file_penyimpanan')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_drive_id')->nullable();
            $table->string('file_nama')->nullable();
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_ukuran')->nullable();
            $table->unsignedSmallInteger('nilai_maksimal')->default(100);
            $table->string('status', 16)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['kelas_id', 'status', 'tenggat_at']);
        });

        Schema::create('pengumpulan_tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tugas_id')->constrained('tugas')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->text('catatan')->nullable();
            $table->string('file_penyimpanan')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_drive_id')->nullable();
            $table->string('file_nama')->nullable();
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_ukuran')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->boolean('terlambat')->default(false);
            $table->unsignedSmallInteger('nilai')->nullable();
            $table->text('umpan_balik')->nullable();
            $table->timestamp('dinilai_at')->nullable();
            $table->foreignId('dinilai_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tugas_id', 'mahasiswa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumpulan_tugas');
        Schema::dropIfExists('tugas');
    }
};
