<?php

namespace Database\Seeders;

use App\Models\MahasiswaPindahan;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Database\Seeder;

class MahasiswaPindahanSeeder extends Seeder
{
    public function run(): void
    {
        $prodi = Prodi::query()->where('kode_prodi', 'TI')->first() ?? Prodi::query()->first();
        $tahun = TahunAkademik::query()->where('is_aktif', true)->first() ?? TahunAkademik::query()->first();

        if ($prodi === null || $tahun === null) {
            return;
        }

        $admin = User::query()->whereHas('roles', fn ($query) => $query->where('name', 'admin_akademik'))->first()
            ?? User::query()->first();

        MahasiswaPindahan::updateOrCreate(
            ['email' => 'pindahan.contoh@example.test'],
            [
                'nama' => 'Rizky Ananda Pratama',
                'nik' => '3273011205040001',
                'nisn' => '0091234567',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '2004-05-12',
                'no_hp' => '081234567890',
                'email' => 'pindahan.contoh@example.test',
                'alamat' => 'Jl. Contoh No. 1, Kota Bandung',
                'perguruan_tinggi_asal' => 'Universitas Contoh Nusantara',
                'prodi_asal' => 'Teknik Informatika',
                'jenjang_asal' => 'S1',
                'nim_asal' => '21012345',
                'semester_asal' => 4,
                'ipk_asal' => 3.45,
                'akreditasi_prodi_asal' => 'Baik Sekali',
                'prodi_id' => $prodi->id,
                'angkatan' => 2026,
                'tahun_akademik_id' => $tahun->id,
                'alasan_pindah' => 'Mengikuti domisili keluarga di kota tujuan.',
                'transkrip' => null,
                'surat_pindah' => null,
                'akreditasi' => null,
                'status' => 'draft',
                'diajukan_oleh' => $admin?->id,
            ],
        );
    }
}
