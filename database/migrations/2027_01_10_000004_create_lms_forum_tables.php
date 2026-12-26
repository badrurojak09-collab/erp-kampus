<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forum_topik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('judul');
            $table->text('isi');
            $table->string('status', 16)->default('buka');
            $table->boolean('is_pinned')->default(false);
            $table->string('file_penyimpanan')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_drive_id')->nullable();
            $table->string('file_nama')->nullable();
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_ukuran')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['kelas_id', 'is_pinned', 'created_at']);
        });

        Schema::create('forum_balasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topik_id')->constrained('forum_topik')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('isi');
            $table->string('file_penyimpanan')->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_drive_id')->nullable();
            $table->string('file_nama')->nullable();
            $table->string('file_mime')->nullable();
            $table->unsignedBigInteger('file_ukuran')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_balasan');
        Schema::dropIfExists('forum_topik');
    }
};
