<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kurikulum', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('prodi')->restrictOnDelete();
            $table->string('nama', 100);
            $table->unsignedSmallInteger('tahun_mulai');
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['prodi_id', 'is_aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kurikulum');
    }
};
