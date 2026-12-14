<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Database\Seeder;

class KrsSeeder extends Seeder
{
    public function run(): void
    {
        $penyetuju = User::where('email', 'dosen@kampus.test')->first();

        $data = [
            // Semester lalu, sudah disetujui dan bernilai
            ['nim' => '2023TI001', 'tahun' => '2025/2026', 'semester' => 'genap', 'status' => 'disetujui', 'kelas' => ['TI201 A', 'TI202 A']],
            ['nim' => '2023TI002', 'tahun' => '2025/2026', 'semester' => 'genap', 'status' => 'disetujui', 'kelas' => ['TI201 A', 'TI202 A']],
            ['nim' => '2023TI004', 'tahun' => '2025/2026', 'semester' => 'genap', 'status' => 'disetujui', 'kelas' => ['TI201 A', 'TI202 A']],
            ['nim' => '2023SI001', 'tahun' => '2025/2026', 'semester' => 'genap', 'status' => 'disetujui', 'kelas' => ['SI201 A']],
            ['nim' => '2022MJ001', 'tahun' => '2025/2026', 'semester' => 'genap', 'status' => 'disetujui', 'kelas' => ['MJ201 A']],
            ['nim' => '2022AK001', 'tahun' => '2025/2026', 'semester' => 'genap', 'status' => 'disetujui', 'kelas' => ['AK201 A']],

            // Semester aktif dengan berbagai status
            ['nim' => '2023TI001', 'tahun' => '2026/2027', 'semester' => 'ganjil', 'status' => 'disetujui', 'kelas' => ['TI301 A']],
            ['nim' => '2023TI002', 'tahun' => '2026/2027', 'semester' => 'ganjil', 'status' => 'diajukan', 'kelas' => ['TI301 A', 'TI302 A']],
            ['nim' => '2023TI004', 'tahun' => '2026/2027', 'semester' => 'ganjil', 'status' => 'draf', 'kelas' => ['TI301 A']],
            ['nim' => '2023SI001', 'tahun' => '2026/2027', 'semester' => 'ganjil', 'status' => 'diajukan', 'kelas' => ['SI301 A']],
            ['nim' => '2022MJ001', 'tahun' => '2026/2027', 'semester' => 'ganjil', 'status' => 'disetujui', 'kelas' => ['MJ301 A']],
            ['nim' => '2022AK001', 'tahun' => '2026/2027', 'semester' => 'ganjil', 'status' => 'disetujui', 'kelas' => ['AK301 A']],
            ['nim' => '2024TI006', 'tahun' => '2026/2027', 'semester' => 'ganjil', 'status' => 'draf', 'kelas' => ['TI101 A']],
        ];

        foreach ($data as $baris) {
            $mahasiswa = Mahasiswa::where('nim', $baris['nim'])->first();
            $tahun = TahunAkademik::where('tahun', $baris['tahun'])->where('semester', $baris['semester'])->first();

            if (! $mahasiswa || ! $tahun) {
                continue;
            }

            $krs = Krs::updateOrCreate(
                ['mahasiswa_id' => $mahasiswa->id, 'tahun_akademik_id' => $tahun->id],
                [
                    'status' => $baris['status'],
                    'diajukan_at' => in_array($baris['status'], ['diajukan', 'disetujui'], true) ? now() : null,
                    'disetujui_at' => $baris['status'] === 'disetujui' ? now() : null,
                    'disetujui_oleh_id' => $baris['status'] === 'disetujui' ? $penyetuju?->id : null,
                ],
            );

            foreach ($baris['kelas'] as $labelKelas) {
                [$kodeMk, $kodeKelas] = explode(' ', $labelKelas);

                $kelas = Kelas::query()
                    ->where('tahun_akademik_id', $tahun->id)
                    ->where('kode_kelas', $kodeKelas)
                    ->whereHas('mataKuliah', fn ($query) => $query->where('kode', $kodeMk))
                    ->first();

                if (! $kelas) {
                    continue;
                }

                $krs->items()->updateOrCreate(
                    ['kelas_id' => $kelas->id],
                    ['sks' => $kelas->mataKuliah->sks],
                );
            }
        }
    }
}
