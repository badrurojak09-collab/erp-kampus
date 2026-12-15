<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tagihan_id')->constrained('tagihan')->cascadeOnDelete();
            $table->string('nomor_referensi', 50);
            $table->enum('metode', ['transfer', 'tunai', 'va', 'e_wallet']);
            $table->date('tanggal_bayar');
            $table->decimal('nominal', 12, 2);
            $table->enum('status', ['menunggu', 'terverifikasi', 'ditolak'])->default('menunggu');
            $table->text('catatan')->nullable();
            $table->foreignId('diverifikasi_oleh_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'tanggal_bayar']);
            $table->index('tagihan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
