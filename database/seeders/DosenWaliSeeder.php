<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use Illuminate\Database\Seeder;

class DosenWaliSeeder extends Seeder
{
    public function run(): void
    {
        $waliPerProdi = [
            'TI' => '0512038501',
            'SI' => '0508128803',
            'MJ' => '0507037805',
            'AK' => '0509079107',
        ];

        foreach ($waliPerProdi as $kodeProdi => $nidn) {
            $prodi = Prodi::where('kode_prodi', $kodeProdi)->first();
            $dosen = Dosen::where('nidn', $nidn)->first();

            if (! $prodi || ! $dosen) {
                continue;
            }

            Mahasiswa::where('prodi_id', $prodi->id)->update(['dosen_wali_id' => $dosen->id]);
        }
    }
}
