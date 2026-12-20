<?php

namespace Database\Seeders;

use App\Models\TahunAkademik;
use Illuminate\Database\Seeder;

class TahunAkademikSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'tahun' => '2025/2026', 'semester' => 'genap', 'tanggal_mulai' => '2026-02-01', 'tanggal_selesai' => '2026-07-31',
                'jumlah_pertemuan' => 16, 'is_aktif' => false,
                'krs_mulai_at' => '2026-01-15 08:00:00', 'krs_selesai_at' => '2026-02-15 23:59:00',
                'nilai_mulai_at' => '2026-06-01 08:00:00', 'nilai_selesai_at' => '2026-07-05 23:59:00', 'nilai_sah_at' => '2026-07-15',
            ],
            [
                'tahun' => '2026/2027', 'semester' => 'ganjil', 'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-01-31',
                'jumlah_pertemuan' => 16, 'is_aktif' => true,
                'krs_mulai_at' => '2026-08-15 08:00:00', 'krs_selesai_at' => '2026-09-15 23:59:00',
                'nilai_mulai_at' => '2026-12-01 08:00:00', 'nilai_selesai_at' => '2027-01-10 23:59:00', 'nilai_sah_at' => '2027-01-20',
            ],
        ];

        foreach ($data as $tahunAkademik) {
            TahunAkademik::updateOrCreate(
                ['tahun' => $tahunAkademik['tahun'], 'semester' => $tahunAkademik['semester']],
                $tahunAkademik,
            );
        }
    }
}
