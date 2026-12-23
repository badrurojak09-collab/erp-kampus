<?php

namespace Database\Seeders;

use App\Models\MahasiswaPindahan;
use App\Models\MataKuliah;
use App\Models\PindahanKonversi;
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

        $pindahan = MahasiswaPindahan::updateOrCreate(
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

        $mkTujuan = MataKuliah::query()
            ->where('prodi_id', $prodi->id)
            ->orderBy('kode')
            ->limit(3)
            ->get();

        $contohKonversi = [
            [
                'mata_kuliah_asal' => 'Algoritma dan Pemrograman',
                'kode_mk_asal' => 'IF101',
                'sks_asal' => 3,
                'nilai_asal' => 'A',
                'nilai_angka_asal' => 4.00,
                'sks_diakui' => 3,
                'nilai_huruf' => 'A',
                'nilai_angka' => 4.00,
                'keterangan' => 'Setara dengan mata kuliah dasar pemrograman.',
            ],
            [
                'mata_kuliah_asal' => 'Basis Data',
                'kode_mk_asal' => 'IF201',
                'sks_asal' => 3,
                'nilai_asal' => 'AB',
                'nilai_angka_asal' => 3.50,
                'sks_diakui' => 3,
                'nilai_huruf' => 'AB',
                'nilai_angka' => 3.50,
                'keterangan' => 'Setara dengan mata kuliah basis data.',
            ],
            [
                'mata_kuliah_asal' => 'Jaringan Komputer',
                'kode_mk_asal' => 'IF301',
                'sks_asal' => 2,
                'nilai_asal' => 'B',
                'nilai_angka_asal' => 3.00,
                'sks_diakui' => 2,
                'nilai_huruf' => 'B',
                'nilai_angka' => 3.00,
                'keterangan' => 'Perlu penyesuaian dengan mata kuliah tujuan.',
            ],
        ];

        foreach ($contohKonversi as $indeks => $baris) {
            $mk = $mkTujuan[$indeks] ?? null;

            PindahanKonversi::updateOrCreate(
                [
                    'mahasiswa_pindahan_id' => $pindahan->id,
                    'kode_mk_asal' => $baris['kode_mk_asal'],
                ],
                array_merge($baris, [
                    'mata_kuliah_id' => $mk?->id,
                    'sks_diakui' => $mk !== null ? min((int) $baris['sks_diakui'], (int) $baris['sks_asal']) : 0,
                    'status' => 'draft',
                    'catatan_penolakan' => null,
                    'diputuskan_oleh' => null,
                    'diputuskan_at' => null,
                ]),
            );
        }
    }
}
