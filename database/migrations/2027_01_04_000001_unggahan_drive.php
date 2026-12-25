<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pengaturan_sistem')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                if (! Schema::hasColumn('pengaturan_sistem', 'unggahan_drive')) {
                    $table->boolean('unggahan_drive')->default(false);
                }
            });
        }

        if (Schema::hasTable('pembayaran')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                if (! Schema::hasColumn('pembayaran', 'bukti_bayar_drive_id')) {
                    $table->string('bukti_bayar_drive_id')->nullable();
                }
                if (! Schema::hasColumn('pembayaran', 'bukti_bayar_penyimpanan')) {
                    $table->string('bukti_bayar_penyimpanan', 20)->default('lokal');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pembayaran')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                foreach (['bukti_bayar_drive_id', 'bukti_bayar_penyimpanan'] as $kolom) {
                    if (Schema::hasColumn('pembayaran', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }

        if (Schema::hasTable('pengaturan_sistem')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                if (Schema::hasColumn('pengaturan_sistem', 'unggahan_drive')) {
                    $table->dropColumn('unggahan_drive');
                }
            });
        }
    }
};
