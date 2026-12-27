<?php

namespace Database\Seeders\Demo;

use App\Models\Mahasiswa;
use App\Models\RepositoriKarya;
use App\Models\Skripsi;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoRepositoriSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@kampus.test')->first() ?? User::first();
        $tahun = TahunAkademik::where('is_aktif', true)->first() ?? TahunAkademik::first();

        $skripsiList = Skripsi::orderBy('id')->take(5)->get();
        foreach ($skripsiList as $sk) {
            RepositoriKarya::firstOrCreate(
                ['skripsi_id' => $sk->id],
                [
                    'mahasiswa_id' => $sk->mahasiswa_id,
                    'prodi_id' => $sk->mahasiswa?->prodi_id,
                    'tahun_akademik_id' => $sk->tahun_akademik_id ?? $tahun?->id,
                    'jenis_karya' => 'skripsi',
                    'judul' => $sk->judul,
                    'abstrak' => 'Abstrak karya ilmiah demo.',
                    'kata_kunci' => 'kampus, akademik, sistem',
                    'bahasa' => 'id',
                    'pembimbing1_id' => $sk->dosen_pembimbing1_id,
                    'pembimbing2_id' => $sk->dosen_pembimbing2_id,
                    'tahun_terbit' => 2026,
                    'status' => 'terverifikasi',
                    'akses' => 'publik',
                    'diunggah_oleh_id' => $admin?->id,
                    'diverifikasi_oleh_id' => $admin?->id,
                    'diverifikasi_at' => now(),
                    'token_verifikasi' => 'repo-token-'.$sk->id,
                ],
            );
        }

        // Tambahan karya mandiri
        $mhsList = Mahasiswa::where('status', 'aktif')->take(5)->get();
        foreach ($mhsList as $mhs) {
            RepositoriKarya::firstOrCreate(
                ['mahasiswa_id' => $mhs->id, 'judul' => 'Karya Ilmiah '.$mhs->nama],
                [
                    'prodi_id' => $mhs->prodi_id,
                    'tahun_akademik_id' => $tahun?->id,
                    'jenis_karya' => 'artikel',
                    'abstrak' => 'Abstrak artikel demo.',
                    'kata_kunci' => 'demo, penelitian',
                    'bahasa' => 'id',
                    'tahun_terbit' => 2026,
                    'status' => 'draft',
                    'akses' => 'publik',
                    'diunggah_oleh_id' => $mhs->user_id,
                    'token_verifikasi' => 'repo-token-mhs-'.$mhs->id,
                ],
            );
        }
    }
}
