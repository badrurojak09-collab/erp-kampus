<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akreditasi_prodi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->unique()->constrained('prodi')->restrictOnDelete();
            $table->string('peringkat', 30);
            $table->string('lembaga', 50);
            $table->string('nomor_sk', 100);
            $table->date('tanggal_sk');
            $table->date('masa_berlaku_akhir');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akreditasi_prodi');
    }
};
