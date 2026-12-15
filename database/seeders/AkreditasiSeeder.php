<?php

namespace Database\Seeders;

use App\Models\AkreditasiInstitusi;
use App\Models\AkreditasiProdi;
use App\Models\Prodi;
use Illuminate\Database\Seeder;

class AkreditasiSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'TI' => [
                'peringkat' => 'Baik Sekali',
                'lembaga' => 'LAM-INFOKOM',
                'nomor_sk' => '1234/SK/LAM-INFOKOM/Akred/IV/2024',
                'tanggal_sk' => today()->subMonths(21)->toDateString(),
                // Sengaja mendekati kedaluwarsa (kurang dari 6 bulan).
                'masa_berlaku_akhir' => today()->addMonths(3)->toDateString(),
            ],
            'SI' => [
                'peringkat' => 'Unggul',
                'lembaga' => 'BAN-PT',
                'nomor_sk' => '2501/SK/BAN-PT/Akred/S/V/2023',
                'tanggal_sk' => today()->subYears(2)->toDateString(),
                'masa_berlaku_akhir' => today()->addYears(3)->toDateString(),
            ],
            'MJ' => [
                'peringkat' => 'Baik',
                'lembaga' => 'LAMEMBA',
                'nomor_sk' => '0789/SK/LAMEMBA/Akred/VI/2024',
                'tanggal_sk' => today()->subYear()->toDateString(),
                'masa_berlaku_akhir' => today()->addYears(2)->toDateString(),
            ],
            'AK' => [
                'peringkat' => 'A',
                'lembaga' => 'BAN-PT',
                'nomor_sk' => '0912/SK/BAN-PT/Akred/D3/IX/2022',
                'tanggal_sk' => today()->subYears(2)->toDateString(),
                'masa_berlaku_akhir' => today()->addYear()->toDateString(),
            ],
        ];

        foreach ($data as $kode => $akreditasi) {
            $prodi = Prodi::where('kode_prodi', $kode)->first();

            if (! $prodi) {
                continue;
            }

            AkreditasiProdi::updateOrCreate(['prodi_id' => $prodi->id], $akreditasi);
        }

        AkreditasiInstitusi::updateOrCreate(
            ['id' => 1],
            [
                'peringkat' => 'Baik Sekali',
                'lembaga' => 'BAN-PT',
                'nomor_sk' => '0042/SK/BAN-PT/Ak/Inst/III/2023',
                'tanggal_sk' => today()->subYear()->toDateString(),
                'masa_berlaku_akhir' => today()->addYears(2)->toDateString(),
            ],
        );
    }
}
