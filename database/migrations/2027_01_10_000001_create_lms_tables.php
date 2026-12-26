<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materi_ajar', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->unsignedSmallInteger('pertemuan')->default(1);
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->string('file_penyimpanan')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_drive_id')->nullable();
            $table->string('file_nama')->nullable();
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_ukuran')->nullable();
            $table->string('tautan', 2048)->nullable();
            $table->string('status', 16)->default('draft');
            $table->unsignedInteger('urutan')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['kelas_id', 'pertemuan', 'urutan']);
        });

        Schema::create('pengumuman_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul');
            $table->text('isi');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('lms_baca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('jenis', 32);
            $table->unsignedBigInteger('item_id');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'jenis', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_baca');
        Schema::dropIfExists('pengumuman_kelas');
        Schema::dropIfExists('materi_ajar');
    }
};
