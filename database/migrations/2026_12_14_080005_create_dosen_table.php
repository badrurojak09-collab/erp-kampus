<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen', function (Blueprint $table) {
            $table->id();
            $table->string('nidn', 20)->unique();
            $table->string('nama', 100);
            $table->foreignId('prodi_id')->constrained('prodi')->restrictOnDelete();
            $table->string('jabatan_akademik', 50);
            $table->enum('pendidikan_terakhir', ['S2', 'S3']);
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'prodi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen');
    }
};
