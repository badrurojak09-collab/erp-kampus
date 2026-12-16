<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman_target', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengumuman_id')->constrained('pengumuman')->cascadeOnDelete();
            $table->string('jenis', 20);
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('peran', 30)->nullable();

            $table->index(['pengumuman_id', 'jenis']);
            $table->index(['jenis', 'target_id']);
        });

        Schema::table('pengumuman', function (Blueprint $table) {
            $table->string('target', 20)->default('semua')->change();
        });
    }

    public function down(): void
    {
        Schema::table('pengumuman', function (Blueprint $table) {
            $table->enum('target', ['semua', 'peran', 'prodi'])->default('semua')->change();
        });

        Schema::dropIfExists('pengumuman_target');
    }
};
