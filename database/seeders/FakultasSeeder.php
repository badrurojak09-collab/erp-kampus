<?php

namespace Database\Seeders;

use App\Models\Fakultas;
use Illuminate\Database\Seeder;

class FakultasSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['kode' => 'FT', 'nama' => 'Fakultas Teknik', 'dekan' => 'Dr. Ir. Bambang Wijaya, M.T.'],
            ['kode' => 'FEB', 'nama' => 'Fakultas Ekonomi dan Bisnis', 'dekan' => 'Dr. Sri Rahayu, S.E., M.M.'],
        ];

        foreach ($data as $fakultas) {
            Fakultas::updateOrCreate(['kode' => $fakultas['kode']], $fakultas);
        }
    }
}
