<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use Illuminate\Database\Seeder;

class JabatanSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['nama' => 'Dosen Tetap', 'keterangan' => 'Dosen dengan status pegawai tetap.'],
            ['nama' => 'Dosen Kontrak', 'keterangan' => 'Dosen dengan perjanjian kerja waktu tertentu.'],
            ['nama' => 'Kepala Biro', 'keterangan' => 'Pimpinan bagian di tingkat biro.'],
            ['nama' => 'Kepala Unit', 'keterangan' => 'Pimpinan unit kerja.'],
            ['nama' => 'Staf Administrasi', 'keterangan' => 'Tenaga kependidikan pelaksana administrasi.'],
        ];

        foreach ($data as $item) {
            Jabatan::updateOrCreate(['nama' => $item['nama']], $item);
        }
    }
}
