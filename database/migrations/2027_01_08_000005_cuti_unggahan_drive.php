<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cuti')) {
            return;
        }
        Schema::table('cuti', function (Blueprint $table) {
            if (! Schema::hasColumn('cuti', 'dokumen_drive_id')) {
                $table->string('dokumen_drive_id')->nullable();
            }
            if (! Schema::hasColumn('cuti', 'dokumen_drive_url')) {
                $table->string('dokumen_drive_url')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('cuti')) {
            return;
        }
        Schema::table('cuti', function (Blueprint $table) {
            foreach (['dokumen_drive_id', 'dokumen_drive_url'] as $c) {
                if (Schema::hasColumn('cuti', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
