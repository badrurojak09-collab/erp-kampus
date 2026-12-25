<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bkd_kegiatan')) {
            return;
        }
        Schema::table('bkd_kegiatan', function (Blueprint $table) {
            if (! Schema::hasColumn('bkd_kegiatan', 'file_bukti_drive_id')) {
                $table->string('file_bukti_drive_id')->nullable();
            }
            if (! Schema::hasColumn('bkd_kegiatan', 'file_bukti_penyimpanan')) {
                $table->string('file_bukti_penyimpanan', 20)->default('lokal');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('bkd_kegiatan')) {
            return;
        }
        Schema::table('bkd_kegiatan', function (Blueprint $table) {
            foreach (['file_bukti_drive_id', 'file_bukti_penyimpanan'] as $c) {
                if (Schema::hasColumn('bkd_kegiatan', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
