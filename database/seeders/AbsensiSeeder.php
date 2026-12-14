<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Database\Seeder;

class AbsensiSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = TahunAkademik::where('tahun', '2025/2026')->where('semester', 'genap')->first();
        $kelas = $tahun ? Kelas::query()
            ->where('tahun_akademik_id', $tahun->id)
            ->where('kode_kelas', 'A')
            ->whereHas('mataKuliah', fn ($query) => $query->where('kode', 'TI201'))
            ->first() : null;

        if (! $kelas) {
            return;
        }

        $pencatat = User::where('email', 'dosen@kampus.test')->first();

        $data = [
            '2023TI001' => ['hadir', 'hadir', 'sakit'],
            '2023TI002' => ['hadir', 'izin', 'hadir'],
            '2023TI004' => ['hadir', 'alfa', 'hadir'],
        ];

        foreach ($data as $nim => $statusPerPertemuan) {
            $mahasiswa = Mahasiswa::where('nim', $nim)->first();

            if (! $mahasiswa) {
                continue;
            }

            $terdaftar = Krs::where('mahasiswa_id', $mahasiswa->id)
                ->where('tahun_akademik_id', $tahun->id)
                ->where('status', 'disetujui')
                ->exists();

            if (! $terdaftar) {
                continue;
            }

            foreach ($statusPerPertemuan as $index => $status) {
                $kelas->absensi()->updateOrCreate(
                    ['mahasiswa_id' => $mahasiswa->id, 'pertemuan' => $index + 1],
                    ['status' => $status, 'dicatat_oleh_id' => $pencatat?->id],
                );
            }
        }
    }
}
