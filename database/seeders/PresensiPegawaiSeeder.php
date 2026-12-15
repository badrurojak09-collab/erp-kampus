<?php

namespace Database\Seeders;

use App\Models\Pegawai;
use App\Models\PresensiPegawai;
use Illuminate\Database\Seeder;

class PresensiPegawaiSeeder extends Seeder
{
    public function run(): void
    {
        $mulai = now()->startOfMonth();
        $akhir = now()->startOfDay();

        foreach (Pegawai::orderBy('id')->get() as $index => $pegawai) {
            $tanggal = $mulai->copy();
            $hari = 0;

            while ($tanggal->lte($akhir)) {
                if ($tanggal->isWeekday()) {
                    $hari++;
                    $status = 'hadir';
                    $masuk = '08:00';
                    $pulang = '16:00';

                    if ($hari % 9 === 0) {
                        $status = 'telat';
                        $masuk = '08:25';
                    } elseif ($hari % 13 === 0) {
                        $status = 'alfa';
                        $masuk = null;
                        $pulang = null;
                    } elseif ($hari % 11 === 0) {
                        $status = 'izin';
                        $masuk = null;
                        $pulang = null;
                    }

                    PresensiPegawai::updateOrCreate(
                        ['pegawai_id' => $pegawai->id, 'tanggal' => $tanggal->toDateString()],
                        [
                            'jam_masuk' => $masuk,
                            'jam_pulang' => $pulang,
                            'status' => $status,
                        ],
                    );
                }

                $tanggal->addDay();
            }
        }
    }
}
