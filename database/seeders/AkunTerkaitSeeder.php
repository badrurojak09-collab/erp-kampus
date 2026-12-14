<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Seeder;

class AkunTerkaitSeeder extends Seeder
{
    /**
     * Hubungkan akun demo dosen dan mahasiswa ke data induknya.
     */
    public function run(): void
    {
        $akunDosen = User::where('email', 'dosen@kampus.test')->first();
        $dataDosen = Dosen::where('nidn', '0512038501')->first();

        if ($akunDosen && $dataDosen) {
            $dataDosen->update(['user_id' => $akunDosen->id]);
        }

        $akunMahasiswa = User::where('email', 'mahasiswa@kampus.test')->first();
        $dataMahasiswa = Mahasiswa::where('nim', '2023TI001')->first();

        if ($akunMahasiswa && $dataMahasiswa) {
            $dataMahasiswa->update(['user_id' => $akunMahasiswa->id]);
        }

        $akunOperator = User::where('email', 'operator.prodi@kampus.test')->first();
        $prodiTeknikInformatika = Prodi::where('kode_prodi', 'TI')->first();

        if ($akunOperator && $prodiTeknikInformatika) {
            $akunOperator->update(['prodi_id' => $prodiTeknikInformatika->id]);
        }
    }
}
