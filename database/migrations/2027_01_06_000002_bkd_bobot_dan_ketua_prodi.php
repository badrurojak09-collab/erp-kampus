<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pengaturan_sistem', 'bkd_sks_pembimbing1')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                $table->decimal('bkd_sks_pembimbing1', 5, 2)->default(0.50);
            });
        }

        if (! Schema::hasColumn('pengaturan_sistem', 'bkd_sks_pembimbing2')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                $table->decimal('bkd_sks_pembimbing2', 5, 2)->default(0.25);
            });
        }

        if (! Schema::hasColumn('pengaturan_sistem', 'bkd_sks_penguji')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                $table->decimal('bkd_sks_penguji', 5, 2)->default(0.25);
            });
        }

        if (! Schema::hasColumn('pengaturan_sistem', 'bkd_sks_tugas')) {
            Schema::table('pengaturan_sistem', function (Blueprint $table) {
                $table->decimal('bkd_sks_tugas', 5, 2)->default(3.00);
            });
        }

        if (! Schema::hasColumn('prodi', 'ketua_prodi_nama')) {
            Schema::table('prodi', function (Blueprint $table) {
                $table->string('ketua_prodi_nama', 150)->nullable();
            });
        }

        if (! Schema::hasColumn('prodi', 'ketua_prodi_gelar')) {
            Schema::table('prodi', function (Blueprint $table) {
                $table->string('ketua_prodi_gelar', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('prodi', 'ketua_prodi_nidn')) {
            Schema::table('prodi', function (Blueprint $table) {
                $table->string('ketua_prodi_nidn', 50)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'pengaturan_sistem' => ['bkd_sks_pembimbing1', 'bkd_sks_pembimbing2', 'bkd_sks_penguji', 'bkd_sks_tugas'],
            'prodi' => ['ketua_prodi_nama', 'ketua_prodi_gelar', 'ketua_prodi_nidn'],
        ] as $tabel => $kolom) {
            foreach ($kolom as $nama) {
                if (Schema::hasColumn($tabel, $nama)) {
                    Schema::table($tabel, function (Blueprint $table) use ($nama) {
                        $table->dropColumn($nama);
                    });
                }
            }
        }
    }
};
