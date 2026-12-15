<?php

namespace Database\Seeders;

use App\Models\PengaturanPerpustakaan;
use Illuminate\Database\Seeder;

class PengaturanPerpustakaanSeeder extends Seeder
{
    public function run(): void
    {
        PengaturanPerpustakaan::query()->firstOrCreate(['id' => 1], [
            'denda_per_hari' => config('perpustakaan.denda_per_hari', 1000),
            'maks_pinjam' => config('perpustakaan.maks_pinjam', 3),
            'lama_pinjam_hari' => config('perpustakaan.lama_pinjam_hari', 7),
        ]);
    }
}
