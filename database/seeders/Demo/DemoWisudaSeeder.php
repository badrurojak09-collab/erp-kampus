<?php

namespace Database\Seeders\Demo;

use App\Models\Mahasiswa;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Models\Wisuda;
use App\Models\WisudaPeserta;
use App\Models\Yudisium;
use Illuminate\Database\Seeder;

class DemoWisudaSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@kampus.test')->first() ?? User::first();
        $tahun = TahunAkademik::orderBy('id')->first();

        $wisuda = Wisuda::firstOrCreate(
            ['tahun_wisuda' => 2026],
            [
                'tanggal_wisuda' => '2026-09-20',
                'lokasi' => 'Auditorium Kampus Utama',
                'kuota' => 500,
                'biaya' => 750000,
                'keterangan' => 'Wisuda periode 2026.',
            ],
        );

        $alumni = Mahasiswa::where('status', 'lulus')->orderBy('id')->take(120)->get();
        foreach ($alumni as $idx => $mhs) {
            $gelar = str_contains($mhs->prodi?->jenjang ?? '', 'D3') ? 'A.Md.' : 'S.Kom.';
            Yudisium::firstOrCreate(
                ['mahasiswa_id' => $mhs->id, 'periode' => 'Yudisium 2026'],
                [
                    'tahun_akademik_id' => $tahun?->id,
                    'tanggal_daftar' => '2026-07-01',
                    'tanggal_yudisium' => '2026-08-01',
                    'status' => 'lulus_yudisium',
                    'ipk' => 3.0 + ($idx % 10) * 0.1,
                    'total_sks' => 144,
                    'catatan' => 'Lulus yudisium.',
                    'diproses_oleh_id' => $admin?->id,
                    'nomor_ijazah' => 'IJZ/2026/'.str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                    'tanggal_ijazah' => '2026-08-15',
                    'gelar' => $gelar,
                    'nomor_sk' => 'SK/120/YUDISIUM/2026',
                    'token_verifikasi' => 'yudisium-token-'.$mhs->id,
                ],
            );

            WisudaPeserta::firstOrCreate(
                ['wisuda_id' => $wisuda->id, 'mahasiswa_id' => $mhs->id],
                [
                    'tanggal_daftar' => '2026-08-20',
                    'status' => 'lunas',
                    'jumlah_tamu' => 2,
                ],
            );
        }
    }
}
