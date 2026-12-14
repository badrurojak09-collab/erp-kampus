<?php

namespace Database\Seeders;

use App\Models\TahunAkademik;
use Illuminate\Database\Seeder;

class TahunAkademikSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['tahun' => '2025/2026', 'semester' => 'genap', 'is_aktif' => false],
            ['tahun' => '2026/2027', 'semester' => 'ganjil', 'is_aktif' => true],
        ];

        foreach ($data as $tahunAkademik) {
            TahunAkademik::updateOrCreate(
                ['tahun' => $tahunAkademik['tahun'], 'semester' => $tahunAkademik['semester']],
                $tahunAkademik,
            );
        }
    }
}
