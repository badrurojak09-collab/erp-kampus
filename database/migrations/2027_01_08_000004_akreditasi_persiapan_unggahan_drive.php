<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('akreditasi_borang')) {
            Schema::table('akreditasi_borang', function (Blueprint $table) {
                if (! Schema::hasColumn('akreditasi_borang', 'file_drive_id')) {
                    $table->string('file_drive_id')->nullable();
                }
                if (! Schema::hasColumn('akreditasi_borang', 'file_drive_url')) {
                    $table->string('file_drive_url')->nullable();
                }
            });
        }
        if (Schema::hasTable('akreditasi_butir')) {
            Schema::table('akreditasi_butir', function (Blueprint $table) {
                if (! Schema::hasColumn('akreditasi_butir', 'lampiran_drive_id')) {
                    $table->string('lampiran_drive_id')->nullable();
                }
                if (! Schema::hasColumn('akreditasi_butir', 'lampiran_drive_url')) {
                    $table->string('lampiran_drive_url')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('akreditasi_borang')) {
            Schema::table('akreditasi_borang', function (Blueprint $table) {
                foreach (['file_drive_id', 'file_drive_url'] as $c) {
                    if (Schema::hasColumn('akreditasi_borang', $c)) {
                        $table->dropColumn($c);
                    }
                }
            });
        }
        if (Schema::hasTable('akreditasi_butir')) {
            Schema::table('akreditasi_butir', function (Blueprint $table) {
                foreach (['lampiran_drive_id', 'lampiran_drive_url'] as $c) {
                    if (Schema::hasColumn('akreditasi_butir', $c)) {
                        $table->dropColumn($c);
                    }
                }
            });
        }
    }
};
