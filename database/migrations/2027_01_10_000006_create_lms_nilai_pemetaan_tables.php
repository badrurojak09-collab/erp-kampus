<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_nilai_pemetaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('komponen_nilai_id')->constrained('komponen_nilai')->cascadeOnDelete();
            $table->string('sumber', 24);
            $table->json('tugas_ids')->nullable();
            $table->json('kuis_ids')->nullable();
            $table->unsignedSmallInteger('bobot_tugas')->nullable();
            $table->unsignedSmallInteger('bobot_kuis')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('komponen_nilai_id');
            $table->index(['kelas_id', 'sumber']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_nilai_pemetaan');
    }
};
