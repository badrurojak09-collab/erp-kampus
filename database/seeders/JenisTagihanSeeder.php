<?php

namespace Database\Seeders;

use App\Models\JenisTagihan;
use Illuminate\Database\Seeder;

class JenisTagihanSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['kode' => 'SPP', 'nama' => 'SPP / UKT', 'kategori' => 'spp', 'denda_persen' => 2, 'denda_nominal' => 0],
            ['kode' => 'GEDUNG', 'nama' => 'Uang Gedung', 'kategori' => 'uang_gedung', 'denda_persen' => 0, 'denda_nominal' => 0],
            ['kode' => 'PRAK', 'nama' => 'Biaya Praktikum', 'kategori' => 'praktikum', 'denda_persen' => 1, 'denda_nominal' => 0],
            ['kode' => 'WISUDA', 'nama' => 'Biaya Wisuda', 'kategori' => 'wisuda', 'denda_persen' => 0, 'denda_nominal' => 250000],
        ];

        foreach ($data as $baris) {
            JenisTagihan::updateOrCreate(['kode' => $baris['kode']], $baris);
        }
    }
}
