<?php

namespace Database\Seeders\Demo;

use App\Models\PengaturanSistem;
use App\Models\TahunAkademik;
use Illuminate\Database\Seeder;

class DemoInstitusiSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = TahunAkademik::where('is_aktif', true)->first()
            ?? TahunAkademik::orderBy('id')->first();

        PengaturanSistem::updateOrCreate(
            ['id' => 1],
            [
                'nama_institusi' => 'STMIK Nusantara Contoh',
                'jenis_perguruan_tinggi' => 'sekolah_tinggi',
                'alamat' => 'Jl. Pendidikan No. 1, Kota Contoh',
                'telepon' => '021-12345678',
                'email' => 'info@stmiknusantara-contoh.ac.id',
                'format_nim' => '{tahun}{kode_prodi}{urut}',
                'tahun_akademik_id' => $tahun?->id,
                'tema_dasbor' => 'standar',
                'tema_aksen' => 'hijau_hutan',
            ],
        );
    }
}
