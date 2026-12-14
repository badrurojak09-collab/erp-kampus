<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batas_nilai', function (Blueprint $table) {
            $table->id();
            $table->string('huruf', 2)->unique();
            $table->decimal('batas_bawah', 5, 2);
            $table->decimal('bobot_ipk', 3, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batas_nilai');
    }
};
