<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->restrictOnDelete();
            $table->unsignedTinyInteger('pertemuan');
            $table->enum('status', ['hadir', 'sakit', 'izin', 'alfa']);
            $table->foreignId('dicatat_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['kelas_id', 'mahasiswa_id', 'pertemuan']);
            $table->index(['kelas_id', 'pertemuan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi');
    }
};
