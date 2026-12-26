<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presensi_sesi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->unsignedSmallInteger('pertemuan');
            $table->string('kode_hash');
            $table->timestamp('batas_at')->nullable();
            $table->string('status', 16)->default('buka');
            $table->foreignId('dibuka_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibuka_at')->nullable();
            $table->timestamp('ditutup_at')->nullable();
            $table->timestamps();

            $table->index(['kelas_id', 'pertemuan', 'status']);
        });

        Schema::create('presensi_percobaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_id')->constrained('presensi_sesi')->cascadeOnDelete();
            $table->foreignId('mahasiswa_id')->constrained('mahasiswa')->cascadeOnDelete();
            $table->unsignedTinyInteger('jumlah_salah')->default(0);
            $table->boolean('terkunci')->default(false);
            $table->timestamps();

            $table->unique(['sesi_id', 'mahasiswa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi_percobaan');
        Schema::dropIfExists('presensi_sesi');
    }
};
