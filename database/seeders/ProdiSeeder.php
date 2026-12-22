<?php

namespace Database\Seeders;

use App\Models\Fakultas;
use App\Models\Prodi;
use Illuminate\Database\Seeder;

class ProdiSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'kode_prodi' => 'TI',
                'nama' => 'Teknik Informatika',
                'jenjang' => 'S1',
                'fakultas' => 'FT',
                'ketua_prodi_nama' => 'Dr. Budi Santoso',
                'ketua_prodi_gelar' => 'S.Kom., M.Kom.',
                'ketua_prodi_nidn' => '0512038501',
            ],
            ['kode_prodi' => 'SI', 'nama' => 'Sistem Informasi', 'jenjang' => 'S1', 'fakultas' => 'FT'],
            ['kode_prodi' => 'MJ', 'nama' => 'Manajemen', 'jenjang' => 'S1', 'fakultas' => 'FEB'],
            ['kode_prodi' => 'AK', 'nama' => 'Akuntansi', 'jenjang' => 'D3', 'fakultas' => 'FEB'],
        ];

        foreach ($data as $prodi) {
            $fakultas = Fakultas::where('kode', $prodi['fakultas'])->firstOrFail();

            Prodi::updateOrCreate(
                ['kode_prodi' => $prodi['kode_prodi']],
                [
                    'nama' => $prodi['nama'],
                    'jenjang' => $prodi['jenjang'],
                    'fakultas_id' => $fakultas->id,
                    'ketua_prodi_nama' => $prodi['ketua_prodi_nama'] ?? null,
                    'ketua_prodi_gelar' => $prodi['ketua_prodi_gelar'] ?? null,
                    'ketua_prodi_nidn' => $prodi['ketua_prodi_nidn'] ?? null,
                ],
            );
        }
    }
}
