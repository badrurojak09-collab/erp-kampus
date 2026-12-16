<?php

namespace Database\Seeders;

use App\Models\GelombangPmb;
use Illuminate\Database\Seeder;

class GelombangPmbSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'nama' => 'Gelombang 1 2026',
                'tahun' => 2026,
                'tanggal_buka' => today()->subDays(30)->toDateString(),
                'tanggal_tutup' => today()->addDays(30)->toDateString(),
                'kuota' => 100,
                'daya_tampung' => 3,
                'pakai_standar' => false,
                'is_aktif' => true,
            ],
            [
                'nama' => 'Gelombang 2 2026',
                'tahun' => 2026,
                'tanggal_buka' => today()->addDays(20)->toDateString(),
                'tanggal_tutup' => today()->addDays(50)->toDateString(),
                'kuota' => 50,
                'daya_tampung' => 2,
                'pakai_standar' => false,
                'is_aktif' => true,
            ],
            [
                'nama' => 'Gelombang 1 2025',
                'tahun' => 2025,
                'tanggal_buka' => '2025-05-01',
                'tanggal_tutup' => '2025-07-31',
                'kuota' => 50,
                'daya_tampung' => 2,
                'pakai_standar' => false,
                'is_aktif' => true,
            ],
        ];

        foreach ($data as $gelombang) {
            GelombangPmb::updateOrCreate(['nama' => $gelombang['nama']], $gelombang);
        }
    }
}
