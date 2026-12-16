<?php

namespace Database\Seeders;

use App\Models\TahunAkademik;
use Illuminate\Database\Seeder;

class TahunAkademikSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['tahun' => '2025/2026', 'semester' => 'genap', 'tanggal_mulai' => '2026-02-01', 'tanggal_selesai' => '2026-07-31', 'jumlah_pertemuan' => 16, 'is_aktif' => false],
            ['tahun' => '2026/2027', 'semester' => 'ganjil', 'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31', 'jumlah_pertemuan' => 16, 'is_aktif' => true],
        ];

        foreach ($data as $tahunAkademik) {
            TahunAkademik::updateOrCreate(
                ['tahun' => $tahunAkademik['tahun'], 'semester' => $tahunAkademik['semester']],
                $tahunAkademik,
            );
        }
    }
}
