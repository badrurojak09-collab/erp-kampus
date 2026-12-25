<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cuti_akademik')) {
            return;
        }
        Schema::table('cuti_akademik', function (Blueprint $table) {
            if (! Schema::hasColumn('cuti_akademik', 'lampiran_drive_id')) {
                $table->string('lampiran_drive_id')->nullable();
            }
            if (! Schema::hasColumn('cuti_akademik', 'lampiran_drive_url')) {
                $table->string('lampiran_drive_url')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('cuti_akademik')) {
            return;
        }
        Schema::table('cuti_akademik', function (Blueprint $table) {
            foreach (['lampiran_drive_id', 'lampiran_drive_url'] as $c) {
                if (Schema::hasColumn('cuti_akademik', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
