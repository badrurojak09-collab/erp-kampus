<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beasiswa', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->enum('jenis_potongan', ['persen', 'nominal']);
            $table->decimal('nilai', 12, 2);
            $table->foreignId('tahun_akademik_id')->constrained('tahun_akademik')->restrictOnDelete();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->index(['tahun_akademik_id', 'is_aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beasiswa');
    }
};
