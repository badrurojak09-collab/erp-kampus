<?php

namespace Database\Seeders;

use App\Models\JenisTagihan;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\TarifTagihan;
use Illuminate\Database\Seeder;

class TarifTagihanSeeder extends Seeder
{
    public function run(): void
    {
        $spp = JenisTagihan::where('kode', 'SPP')->firstOrFail();
        $praktikum = JenisTagihan::where('kode', 'PRAK')->firstOrFail();
        $gedung = JenisTagihan::where('kode', 'GEDUNG')->firstOrFail();
        $wisuda = JenisTagihan::where('kode', 'WISUDA')->firstOrFail();

        $tarifSpp = ['TI' => 4500000, 'SI' => 4000000, 'MJ' => 3500000, 'AK' => 2800000];
        $tarifPraktikum = ['TI' => 500000, 'SI' => 450000, 'MJ' => 400000, 'AK' => 350000];

        foreach (Prodi::all() as $prodi) {
            $dasar = $tarifSpp[$prodi->kode_prodi] ?? 3000000;

            foreach ([2022, 2023, 2024] as $angkatan) {
                TarifTagihan::updateOrCreate(
                    [
                        'jenis_tagihan_id' => $spp->id,
                        'prodi_id' => $prodi->id,
                        'angkatan' => $angkatan,
                        'mahasiswa_id' => null,
                    ],
                    ['nominal' => $dasar + (($angkatan - 2022) * 200000)],
                );
            }

            TarifTagihan::updateOrCreate(
                [
                    'jenis_tagihan_id' => $praktikum->id,
                    'prodi_id' => $prodi->id,
                    'angkatan' => null,
                    'mahasiswa_id' => null,
                ],
                ['nominal' => $tarifPraktikum[$prodi->kode_prodi] ?? 300000],
            );

            TarifTagihan::updateOrCreate(
                [
                    'jenis_tagihan_id' => $gedung->id,
                    'prodi_id' => $prodi->id,
                    'angkatan' => 2024,
                    'mahasiswa_id' => null,
                ],
                ['nominal' => $dasar * 2],
            );
        }

        TarifTagihan::updateOrCreate(
            [
                'jenis_tagihan_id' => $wisuda->id,
                'prodi_id' => null,
                'angkatan' => null,
                'mahasiswa_id' => null,
            ],
            ['nominal' => 1200000],
        );

        // Contoh tarif khusus: SPP Andi lebih rendah dari tarif prodinya.
        $andi = Mahasiswa::where('nim', '2023TI001')->first();

        if ($andi) {
            TarifTagihan::updateOrCreate(
                [
                    'jenis_tagihan_id' => $spp->id,
                    'prodi_id' => null,
                    'angkatan' => null,
                    'mahasiswa_id' => $andi->id,
                ],
                ['nominal' => 4000000],
            );
        }
    }
}
