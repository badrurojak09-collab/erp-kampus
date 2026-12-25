<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rtm')) {
            return;
        }
        Schema::table('rtm', function (Blueprint $table) {
            if (! Schema::hasColumn('rtm', 'lampiran_drive_id')) {
                $table->string('lampiran_drive_id')->nullable();
            }
            if (! Schema::hasColumn('rtm', 'lampiran_drive_url')) {
                $table->string('lampiran_drive_url')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('rtm')) {
            return;
        }
        Schema::table('rtm', function (Blueprint $table) {
            foreach (['lampiran_drive_id', 'lampiran_drive_url'] as $c) {
                if (Schema::hasColumn('rtm', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
