<?php

namespace Database\Seeders;

use App\Models\PengaturanPmb;
use Illuminate\Database\Seeder;

class PengaturanPmbSeeder extends Seeder
{
    public function run(): void
    {
        $pengaturan = PengaturanPmb::aktif();

        $pengaturan->update([
            'bobot_rapor' => config('pmb.bobot_rapor', 40),
            'bobot_tes' => config('pmb.bobot_tes', 60),
            'daftar_ulang_mulai' => today()->subDays(2)->toDateString(),
            'daftar_ulang_selesai' => today()->addDays(14)->toDateString(),
            'biaya_daftar_ulang' => 500000,
        ]);
    }
}
