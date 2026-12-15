<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kuitansi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembayaran_id')->unique()->constrained('pembayaran')->cascadeOnDelete();
            $table->string('nomor', 30)->unique();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('nomor_urut');
            $table->date('tanggal');
            $table->timestamps();

            $table->unique(['tahun', 'nomor_urut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kuitansi');
    }
};
