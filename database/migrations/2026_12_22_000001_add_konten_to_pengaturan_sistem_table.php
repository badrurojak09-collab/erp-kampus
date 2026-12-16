<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            $table->string('tagline', 200)->nullable();
            $table->text('sambutan')->nullable();
            $table->text('visi')->nullable();
            $table->text('misi')->nullable();
            $table->text('sejarah')->nullable();
            $table->json('sosial_media')->nullable();
            $table->json('keunggulan')->nullable();
            $table->string('foto', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            $table->dropColumn([
                'tagline',
                'sambutan',
                'visi',
                'misi',
                'sejarah',
                'sosial_media',
                'keunggulan',
                'foto',
            ]);
        });
    }
};
