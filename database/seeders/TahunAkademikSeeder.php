<?php

namespace Database\Seeders;

use App\Models\TahunAkademik;
use Illuminate\Database\Seeder;

class TahunAkademikSeeder extends Seeder
{
    public function run(): void
    {
        $data = [];
        $baseYear = 2022;
        $endYear = 2026; // sampai 2026/2027

        for ($i = 0; $i <= ($endYear - $baseYear); $i++) {
            $y = $baseYear + $i;
            $yn = $y + 1;

            $data[] = [
                'tahun' => $y.'/'.$yn,
                'semester' => 'ganjil',
                'tanggal_mulai' => $y.'-09-01',
                'tanggal_selesai' => $y.'-12-31',
                'jumlah_pertemuan' => 16,
                'is_aktif' => false,
                'krs_mulai_at' => $y.'-08-15 08:00:00',
                'krs_selesai_at' => $y.'-09-15 23:59:00',
                'nilai_mulai_at' => $y.'-12-01 08:00:00',
                'nilai_selesai_at' => ($y + 1).'-01-10 23:59:00',
                'nilai_sah_at' => ($y + 1).'-01-20',
            ];

            $data[] = [
                'tahun' => $y.'/'.$yn,
                'semester' => 'genap',
                'tanggal_mulai' => ($y + 1).'-02-01',
                'tanggal_selesai' => ($y + 1).'-07-31',
                'jumlah_pertemuan' => 16,
                'is_aktif' => false,
                'krs_mulai_at' => ($y + 1).'-01-15 08:00:00',
                'krs_selesai_at' => ($y + 1).'-02-15 23:59:00',
                'nilai_mulai_at' => ($y + 1).'-06-01 08:00:00',
                'nilai_selesai_at' => ($y + 1).'-07-05 23:59:00',
                'nilai_sah_at' => ($y + 1).'-07-15',
            ];
        }

        // aktif: 2026/2027 ganjil
        foreach ($data as &$d) {
            $d['is_aktif'] = ($d['tahun'] === '2026/2027' && $d['semester'] === 'ganjil');
        }

        foreach ($data as $tahunAkademik) {
            TahunAkademik::updateOrCreate(
                ['tahun' => $tahunAkademik['tahun'], 'semester' => $tahunAkademik['semester']],
                $tahunAkademik,
            );
        }
    }
}
