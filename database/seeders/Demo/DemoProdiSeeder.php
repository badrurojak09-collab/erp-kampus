<?php

namespace Database\Seeders\Demo;

use App\Models\Prodi;
use Illuminate\Database\Seeder;

class DemoProdiSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['TI', 'Teknik Informatika', 'S1'],
            ['SI', 'Sistem Informasi', 'S1'],
            ['MJ', 'Manajemen', 'S1'],
            ['AK', 'Akuntansi', 'D3'],
            ['TE', 'Teknik Elektro', 'S1'],
            ['MI', 'Manajemen Informatika', 'D3'],
            ['HK', 'Ilmu Hukum', 'S1'],
            ['PS', 'Psikologi', 'S1'],
            ['PG', 'Pendidikan Guru Sekolah Dasar', 'S1'],
            ['DK', 'Desain Komunikasi Visual', 'S1'],
        ];

        foreach ($data as [$kode, $nama, $jenjang]) {
            Prodi::updateOrCreate(
                ['kode_prodi' => $kode],
                [
                    'nama' => $nama,
                    'jenjang' => $jenjang,
                    'fakultas_id' => null,
                ],
            );
        }
    }
}
