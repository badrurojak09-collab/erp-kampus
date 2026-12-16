<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kuota_pmb_prodi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->unique()->constrained('prodi')->cascadeOnDelete();
            $table->unsignedSmallInteger('daya_tampung')->nullable();
            $table->unsignedSmallInteger('kuota')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kuota_pmb_prodi');
    }
};
