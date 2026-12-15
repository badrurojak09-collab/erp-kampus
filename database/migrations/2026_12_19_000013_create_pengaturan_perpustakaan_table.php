<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaturan_perpustakaan', function (Blueprint $table) {
            $table->id();
            $table->decimal('denda_per_hari', 12, 2)->default(1000);
            $table->unsignedSmallInteger('maks_pinjam')->default(3);
            $table->unsignedSmallInteger('lama_pinjam_hari')->default(7);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_perpustakaan');
    }
};
