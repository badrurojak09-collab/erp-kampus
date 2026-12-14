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
            ['kode_prodi' => 'TI', 'nama' => 'Teknik Informatika', 'jenjang' => 'S1', 'fakultas' => 'FT'],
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
                ],
            );
        }
    }
}
