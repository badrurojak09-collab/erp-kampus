<?php

namespace Database\Seeders;

use App\Models\Fakultas;
use App\Models\Prodi;
use App\Models\UnitKerja;
use Illuminate\Database\Seeder;

class UnitKerjaSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Fakultas::all() as $fakultas) {
            UnitKerja::updateOrCreate(
                ['kode' => 'FK-'.$fakultas->kode],
                ['nama' => $fakultas->nama, 'jenis' => 'fakultas', 'fakultas_id' => $fakultas->id],
            );
        }

        foreach (Prodi::all() as $prodi) {
            UnitKerja::updateOrCreate(
                ['kode' => 'PR-'.$prodi->kode_prodi],
                [
                    'nama' => $prodi->nama,
                    'jenis' => 'prodi',
                    'fakultas_id' => $prodi->fakultas_id,
                    'prodi_id' => $prodi->id,
                ],
            );
        }

        $bagian = [
            ['kode' => 'BAAK', 'nama' => 'Bagian Akademik dan Kemahasiswaan'],
            ['kode' => 'BAUK', 'nama' => 'Bagian Keuangan'],
            ['kode' => 'BAU', 'nama' => 'Bagian Umum dan SDM'],
        ];

        foreach ($bagian as $item) {
            UnitKerja::updateOrCreate(['kode' => $item['kode']], $item + ['jenis' => 'bagian']);
        }
    }
}
