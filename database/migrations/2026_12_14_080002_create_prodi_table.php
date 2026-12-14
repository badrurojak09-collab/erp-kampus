<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prodi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fakultas_id')->constrained('fakultas')->restrictOnDelete();
            $table->string('kode_prodi', 10)->unique();
            $table->string('nama', 100);
            $table->enum('jenjang', ['D3', 'S1', 'S2'])->default('S1');
            $table->timestamps();
            $table->softDeletes();

            $table->index('fakultas_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prodi');
    }
};
