<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            if (! Schema::hasColumn('pengaturan_sistem', 'tema_dasbor')) {
                $table->string('tema_dasbor', 20)->nullable()->default('standar');
            }
        });

        // Migrasi nilai lama: toggle aktif + tingkat penuh -> kaca_penuh,
        // aktif + halus -> kaca_halus, mati -> standar.
        if (Schema::hasColumn('pengaturan_sistem', 'dashboard_gaya_kaca')) {
            $baris = DB::table('pengaturan_sistem')->get(['id', 'dashboard_gaya_kaca', 'dashboard_kaca_tingkat']);

            foreach ($baris as $item) {
                $nilai = 'standar';

                if ((bool) $item->dashboard_gaya_kaca) {
                    $nilai = $item->dashboard_kaca_tingkat === 'penuh' ? 'kaca_penuh' : 'kaca_halus';
                }

                DB::table('pengaturan_sistem')
                    ->where('id', $item->id)
                    ->update(['tema_dasbor' => $nilai]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('pengaturan_sistem', function (Blueprint $table) {
            if (Schema::hasColumn('pengaturan_sistem', 'tema_dasbor')) {
                $table->dropColumn('tema_dasbor');
            }
        });
    }
};
