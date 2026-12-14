<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->string('nim', 20)->unique();
            $table->string('nama', 100);
            $table->foreignId('prodi_id')->constrained('prodi')->restrictOnDelete();
            $table->unsignedSmallInteger('angkatan');
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->date('tanggal_lahir');
            $table->string('no_hp', 20)->nullable();
            $table->string('email', 100)->nullable();
            $table->enum('status', ['aktif', 'cuti', 'lulus', 'doa'])->default('aktif');
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'prodi_id']);
            $table->index('angkatan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mahasiswa');
    }
};
