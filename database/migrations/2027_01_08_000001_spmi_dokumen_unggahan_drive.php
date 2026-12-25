<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('spmi_dokumen')) {
            return;
        }
        Schema::table('spmi_dokumen', function (Blueprint $table) {
            if (! Schema::hasColumn('spmi_dokumen', 'file_drive_id')) {
                $table->string('file_drive_id')->nullable();
            }
            if (! Schema::hasColumn('spmi_dokumen', 'file_drive_url')) {
                $table->string('file_drive_url')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('spmi_dokumen')) {
            return;
        }
        Schema::table('spmi_dokumen', function (Blueprint $table) {
            foreach (['file_drive_id', 'file_drive_url'] as $c) {
                if (Schema::hasColumn('spmi_dokumen', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
