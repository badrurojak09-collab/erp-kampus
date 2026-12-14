<?php

namespace Database\Seeders;

use App\Models\MataKuliah;
use App\Models\Prodi;
use Illuminate\Database\Seeder;

class MataKuliahSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['kode' => 'TI101', 'nama' => 'Pengantar Teknologi Informasi', 'sks' => 3, 'semester' => 1, 'prodi' => 'TI', 'jenis' => 'wajib'],
            ['kode' => 'TI102', 'nama' => 'Algoritma dan Pemrograman', 'sks' => 4, 'semester' => 1, 'prodi' => 'TI', 'jenis' => 'wajib'],
            ['kode' => 'TI201', 'nama' => 'Basis Data', 'sks' => 3, 'semester' => 3, 'prodi' => 'TI', 'jenis' => 'wajib'],
            ['kode' => 'TI202', 'nama' => 'Pemrograman Web', 'sks' => 3, 'semester' => 3, 'prodi' => 'TI', 'jenis' => 'wajib'],
            ['kode' => 'TI301', 'nama' => 'Kecerdasan Buatan', 'sks' => 3, 'semester' => 5, 'prodi' => 'TI', 'jenis' => 'wajib'],
            ['kode' => 'TI302', 'nama' => 'Keamanan Informasi', 'sks' => 3, 'semester' => 6, 'prodi' => 'TI', 'jenis' => 'pilihan'],
            ['kode' => 'SI101', 'nama' => 'Pengantar Sistem Informasi', 'sks' => 3, 'semester' => 1, 'prodi' => 'SI', 'jenis' => 'wajib'],
            ['kode' => 'SI201', 'nama' => 'Analisis dan Perancangan Sistem', 'sks' => 3, 'semester' => 3, 'prodi' => 'SI', 'jenis' => 'wajib'],
            ['kode' => 'SI202', 'nama' => 'Sistem Basis Data Lanjut', 'sks' => 3, 'semester' => 4, 'prodi' => 'SI', 'jenis' => 'wajib'],
            ['kode' => 'SI301', 'nama' => 'Manajemen Proyek Teknologi Informasi', 'sks' => 3, 'semester' => 5, 'prodi' => 'SI', 'jenis' => 'wajib'],
            ['kode' => 'SI302', 'nama' => 'Sistem Pendukung Keputusan', 'sks' => 3, 'semester' => 6, 'prodi' => 'SI', 'jenis' => 'pilihan'],
            ['kode' => 'MJ101', 'nama' => 'Pengantar Manajemen', 'sks' => 3, 'semester' => 1, 'prodi' => 'MJ', 'jenis' => 'wajib'],
            ['kode' => 'MJ201', 'nama' => 'Manajemen Keuangan', 'sks' => 3, 'semester' => 3, 'prodi' => 'MJ', 'jenis' => 'wajib'],
            ['kode' => 'MJ202', 'nama' => 'Perilaku Organisasi', 'sks' => 3, 'semester' => 3, 'prodi' => 'MJ', 'jenis' => 'wajib'],
            ['kode' => 'MJ301', 'nama' => 'Manajemen Strategik', 'sks' => 3, 'semester' => 5, 'prodi' => 'MJ', 'jenis' => 'wajib'],
            ['kode' => 'MJ302', 'nama' => 'Kewirausahaan', 'sks' => 2, 'semester' => 6, 'prodi' => 'MJ', 'jenis' => 'pilihan'],
            ['kode' => 'AK101', 'nama' => 'Pengantar Akuntansi', 'sks' => 3, 'semester' => 1, 'prodi' => 'AK', 'jenis' => 'wajib'],
            ['kode' => 'AK201', 'nama' => 'Akuntansi Keuangan Menengah', 'sks' => 3, 'semester' => 3, 'prodi' => 'AK', 'jenis' => 'wajib'],
            ['kode' => 'AK301', 'nama' => 'Auditing', 'sks' => 3, 'semester' => 5, 'prodi' => 'AK', 'jenis' => 'wajib'],
            ['kode' => 'AK302', 'nama' => 'Akuntansi Sektor Publik', 'sks' => 2, 'semester' => 6, 'prodi' => 'AK', 'jenis' => 'pilihan'],
        ];

        foreach ($data as $baris) {
            $prodi = Prodi::where('kode_prodi', $baris['prodi'])->firstOrFail();

            MataKuliah::updateOrCreate(
                ['kode' => $baris['kode']],
                [
                    'nama' => $baris['nama'],
                    'sks' => $baris['sks'],
                    'semester' => $baris['semester'],
                    'prodi_id' => $prodi->id,
                    'jenis' => $baris['jenis'],
                ],
            );
        }
    }
}
