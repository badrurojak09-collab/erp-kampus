<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\TahunAkademik;
use Illuminate\Database\Seeder;

class KelasSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            // Semester lalu (untuk KHS dan transkrip)
            ['tahun' => '2025/2026', 'semester' => 'genap', 'mk' => 'TI201', 'dosen' => '0512038501', 'kode' => 'A', 'ruang' => 'Ruang A-201', 'hari' => 'senin', 'mulai' => '08:00', 'selesai' => '10:30', 'kapasitas' => 40],
            ['tahun' => '2025/2026', 'semester' => 'genap', 'mk' => 'TI202', 'dosen' => '0521069002', 'kode' => 'A', 'ruang' => 'Lab Komputer 1', 'hari' => 'rabu', 'mulai' => '13:00', 'selesai' => '15:30', 'kapasitas' => 35],
            ['tahun' => '2025/2026', 'semester' => 'genap', 'mk' => 'SI201', 'dosen' => '0508128803', 'kode' => 'A', 'ruang' => 'Ruang B-101', 'hari' => 'selasa', 'mulai' => '08:00', 'selesai' => '10:30', 'kapasitas' => 40],
            ['tahun' => '2025/2026', 'semester' => 'genap', 'mk' => 'MJ201', 'dosen' => '0522058606', 'kode' => 'A', 'ruang' => 'Ruang C-201', 'hari' => 'kamis', 'mulai' => '10:00', 'selesai' => '12:30', 'kapasitas' => 40],
            ['tahun' => '2025/2026', 'semester' => 'genap', 'mk' => 'AK201', 'dosen' => '0518089208', 'kode' => 'A', 'ruang' => 'Ruang D-101', 'hari' => 'jumat', 'mulai' => '08:00', 'selesai' => '10:30', 'kapasitas' => 40],

            // Semester aktif
            ['tahun' => '2026/2027', 'semester' => 'ganjil', 'mk' => 'TI101', 'dosen' => '0512038501', 'kode' => 'A', 'ruang' => 'Ruang A-101', 'hari' => 'senin', 'mulai' => '13:00', 'selesai' => '15:30', 'kapasitas' => 40],
            ['tahun' => '2026/2027', 'semester' => 'ganjil', 'mk' => 'TI301', 'dosen' => '0512038501', 'kode' => 'A', 'ruang' => 'Ruang A-202', 'hari' => 'jumat', 'mulai' => '13:00', 'selesai' => '15:30', 'kapasitas' => 30],
            ['tahun' => '2026/2027', 'semester' => 'ganjil', 'mk' => 'TI302', 'dosen' => '0521069002', 'kode' => 'A', 'ruang' => 'Lab Komputer 2', 'hari' => 'selasa', 'mulai' => '13:00', 'selesai' => '15:30', 'kapasitas' => 25],
            ['tahun' => '2026/2027', 'semester' => 'ganjil', 'mk' => 'SI301', 'dosen' => '0508128803', 'kode' => 'A', 'ruang' => 'Ruang B-102', 'hari' => 'kamis', 'mulai' => '08:00', 'selesai' => '10:30', 'kapasitas' => 30],
            ['tahun' => '2026/2027', 'semester' => 'ganjil', 'mk' => 'MJ301', 'dosen' => '0507037805', 'kode' => 'A', 'ruang' => 'Ruang C-202', 'hari' => 'senin', 'mulai' => '10:00', 'selesai' => '12:30', 'kapasitas' => 30],
            ['tahun' => '2026/2027', 'semester' => 'ganjil', 'mk' => 'AK301', 'dosen' => '0509079107', 'kode' => 'A', 'ruang' => 'Ruang D-102', 'hari' => 'rabu', 'mulai' => '08:00', 'selesai' => '10:30', 'kapasitas' => 30],
        ];

        foreach ($data as $baris) {
            $tahun = TahunAkademik::where('tahun', $baris['tahun'])
                ->where('semester', $baris['semester'])
                ->first();
            $mataKuliah = MataKuliah::where('kode', $baris['mk'])->first();
            $dosen = Dosen::where('nidn', $baris['dosen'])->first();

            if (! $tahun || ! $mataKuliah || ! $dosen) {
                continue;
            }

            $kelas = Kelas::updateOrCreate(
                [
                    'mata_kuliah_id' => $mataKuliah->id,
                    'tahun_akademik_id' => $tahun->id,
                    'kode_kelas' => $baris['kode'],
                ],
                [
                    'dosen_id' => $dosen->id,
                    'ruang' => $baris['ruang'],
                    'hari' => $baris['hari'],
                    'jam_mulai' => $baris['mulai'],
                    'jam_selesai' => $baris['selesai'],
                    'kapasitas' => $baris['kapasitas'],
                ],
            );

            $kelas->pastikanKomponenNilaiBaku();
        }
    }
}
