<?php

namespace Database\Seeders;

use App\Models\Beasiswa;
use App\Models\Mahasiswa;
use App\Models\TahunAkademik;
use Illuminate\Database\Seeder;

class BeasiswaSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = TahunAkademik::where('is_aktif', true)->first();

        if (! $tahun) {
            return;
        }

        $prestasi = Beasiswa::updateOrCreate(
            ['nama' => 'Beasiswa Prestasi', 'tahun_akademik_id' => $tahun->id],
            ['jenis_potongan' => 'persen', 'nilai' => 50, 'is_aktif' => true],
        );

        $kip = Beasiswa::updateOrCreate(
            ['nama' => 'Beasiswa KIP Kuliah', 'tahun_akademik_id' => $tahun->id],
            ['jenis_potongan' => 'nominal', 'nilai' => 1500000, 'is_aktif' => true],
        );

        $andi = Mahasiswa::where('nim', '2023TI001')->first();
        $citra = Mahasiswa::where('nim', '2023SI001')->first();

        if ($andi) {
            $prestasi->mahasiswa()->syncWithoutDetaching([$andi->id]);
        }

        if ($citra) {
            $kip->mahasiswa()->syncWithoutDetaching([$citra->id]);
        }
    }
}
