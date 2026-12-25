<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('akreditasi_institusi')) {
            return;
        }
        Schema::table('akreditasi_institusi', function (Blueprint $table) {
            if (! Schema::hasColumn('akreditasi_institusi', 'file_sk_drive_id')) {
                $table->string('file_sk_drive_id')->nullable();
            }
            if (! Schema::hasColumn('akreditasi_institusi', 'file_sk_drive_url')) {
                $table->string('file_sk_drive_url')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('akreditasi_institusi')) {
            return;
        }
        Schema::table('akreditasi_institusi', function (Blueprint $table) {
            foreach (['file_sk_drive_id', 'file_sk_drive_url'] as $c) {
                if (Schema::hasColumn('akreditasi_institusi', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
