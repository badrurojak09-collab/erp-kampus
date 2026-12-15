<?php

namespace Database\Seeders;

use App\Models\JenisTagihan;
use App\Models\TahunAkademik;
use App\Services\KeuanganService;
use Illuminate\Database\Seeder;

class TagihanSeeder extends Seeder
{
    public function run(): void
    {
        $keuangan = app(KeuanganService::class);

        $aktif = TahunAkademik::where('is_aktif', true)->first();
        $lalu = TahunAkademik::where('tahun', '2024/2025')->first()
            ?? TahunAkademik::where('is_aktif', false)->first();

        $spp = JenisTagihan::where('kode', 'SPP')->first();
        $praktikum = JenisTagihan::where('kode', 'PRAK')->first();
        $gedung = JenisTagihan::where('kode', 'GEDUNG')->first();

        if (! $aktif || ! $spp) {
            return;
        }

        // Semester lalu: SPP lewat jatuh tempo, sebagian sudah dibayar.
        if ($lalu) {
            $keuangan->generateTagihan($lalu, $spp, null, null, now()->subYear()->setDate(2025, 9, 10));
        }

        // Semester aktif: SPP dan praktikum untuk semua mahasiswa aktif.
        $keuangan->generateTagihan($aktif, $spp, null, null, now()->addDays(20));

        if ($praktikum) {
            $keuangan->generateTagihan($aktif, $praktikum, null, null, now()->addDays(20));
        }

        // Uang gedung hanya untuk angkatan 2024.
        if ($gedung) {
            $keuangan->generateTagihan($aktif, $gedung, null, 2024, now()->addMonths(2), 'Uang gedung angkatan 2024');
        }
    }
}
