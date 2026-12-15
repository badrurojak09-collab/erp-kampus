<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buku', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->string('pengarang', 150);
            $table->string('penerbit', 150)->nullable();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->string('isbn', 20)->nullable()->unique();
            $table->string('kategori', 60)->nullable();
            $table->unsignedSmallInteger('jumlah_salinan')->default(1);
            $table->unsignedSmallInteger('salinan_tersedia')->default(1);
            $table->text('sinopsis')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buku');
    }
};
