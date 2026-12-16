<?php

namespace Database\Seeders;

use App\Models\GelombangPmb;
use App\Models\JalurPmb;
use App\Models\PendaftaranPmb;
use App\Models\Prodi;
use App\Models\User;
use App\Services\PmbService;
use Illuminate\Database\Seeder;

class PendaftaranPmbSeeder extends Seeder
{
    public function run(): void
    {
        if (PendaftaranPmb::exists()) {
            return;
        }

        $service = app(PmbService::class);

        $gelombang = GelombangPmb::where('nama', 'Gelombang 1 2026')->firstOrFail();
        $reguler = JalurPmb::where('kode', 'REGULER')->firstOrFail();
        $prestasi = JalurPmb::where('kode', 'PRESTASI')->firstOrFail();
        $beasiswa = JalurPmb::where('kode', 'BEASISWA')->firstOrFail();
        $transfer = JalurPmb::where('kode', 'TRANSFER')->firstOrFail();

        $ti = Prodi::where('kode_prodi', 'TI')->firstOrFail();
        $si = Prodi::where('kode_prodi', 'SI')->firstOrFail();
        $mj = Prodi::where('kode_prodi', 'MJ')->firstOrFail();

        // [nama, jenis kelamin, tanggal lahir, prodi 1, prodi 2, jalur, skor rapor, skor tes, status awal]
        $calon = [
            ['Andi Pratama', 'L', '2008-01-15', $ti, $si, $reguler, 88, 92, 'lulus'],
            ['Bunga Lestari', 'P', '2008-02-20', $ti, $si, $prestasi, 85, 90, 'lulus'],
            ['Citra Dewi', 'P', '2008-03-11', $ti, $mj, $reguler, 80, 85, 'lulus'],
            ['Dimas Saputra', 'L', '2008-04-05', $ti, $si, $reguler, 78, 70, 'lulus'],
            ['Eka Putri', 'P', '2008-05-17', $ti, $mj, $beasiswa, 70, 72, 'lulus'],
            ['Fajar Nugroho', 'L', '2008-06-23', $ti, $si, $transfer, 65, 60, 'lulus'],
            ['Gita Ramadhani', 'P', '2008-07-09', $ti, $mj, $prestasi, null, null, 'verifikasi'],
            ['Hendra Wijaya', 'L', '2008-08-30', $ti, $si, $reguler, null, null, 'baru'],
            ['Indah Permata', 'P', '2008-09-14', $si, $mj, $reguler, 90, 88, 'lulus'],
            ['Joko Susilo', 'L', '2008-10-02', $si, $ti, $prestasi, 82, 80, 'lulus'],
            ['Kartika Sari', 'P', '2008-11-21', $si, $mj, $beasiswa, 75, 72, 'lulus'],
            ['Lukman Hakim', 'L', '2008-12-12', $si, $ti, $transfer, 68, 65, 'lulus'],
            ['Maya Anggraini', 'P', '2008-01-28', $si, $mj, $reguler, null, null, 'baru'],
            ['Oscar Mahendra', 'L', '2008-02-08', $ti, $si, $reguler, 60, 55, 'lulus'],
        ];

        $daftar = [];

        foreach ($calon as $i => $row) {
            $nomor = $i + 1;
            $nama = $row[0];

            $pendaftaran = $service->daftar([
                'gelombang_id' => $gelombang->id,
                'jalur_id' => $row[5]->id,
                'prodi_pilihan_1_id' => $row[3]->id,
                'prodi_pilihan_2_id' => $row[4]->id,
                'nama' => $nama,
                'nik' => '3273010101'.str_pad((string) $nomor, 6, '0', STR_PAD_LEFT),
                'nisn' => '001234'.str_pad((string) $nomor, 4, '0', STR_PAD_LEFT),
                'jenis_kelamin' => $row[1],
                'tanggal_lahir' => $row[2],
                'asal_sekolah' => 'SMA Negeri '.($nomor % 5 + 1).' Bandung',
                'jurusan_sekolah' => 'IPA',
                'kota' => 'Bandung',
                'nama_orang_tua' => 'Orang Tua '.$nama,
                'kontak_orang_tua' => '0812000000'.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT),
                'alamat' => 'Jl. Pendidikan No. '.$nomor.', Bandung',
                'email' => strtolower(str_replace(' ', '.', $nama)).'@pmb.test',
                'telepon' => '0813000000'.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT),
            ]);

            $daftar[$nomor] = $pendaftaran;

            if ($row[8] === 'verifikasi') {
                $service->verifikasi($pendaftaran);
            } elseif ($row[8] === 'lulus') {
                $service->verifikasi($pendaftaran);
                $service->simpanSkor($pendaftaran, (float) $row[6], (float) $row[7]);
            }
        }

        $service->hitungPeringkat($gelombang);
        $service->tetapkanStatus($gelombang);

        $admin = User::where('email', 'pmb@kampus.test')->firstOrFail();

        // Calon nomor 1: sudah daftar ulang lengkap (NIM, akun, data mahasiswa).
        $andi = $daftar[1]->fresh();
        $service->konfirmasiDaftarUlang($andi);
        // Data contoh historis tidak membuat jenis tagihan baru agar seeder keuangan tetap memakai 4 jenis bawaan.
        $service->daftarUlang($andi, $admin, null, false, false);

        // Calon nomor 2: sudah konfirmasi daftar ulang, menunggu verifikasi pembayaran.
        $service->konfirmasiDaftarUlang($daftar[2]->fresh());

        // Calon nomor 14: contoh calon gugur karena tidak daftar ulang sampai batas tanggal.
        $daftar[14]->fresh()->update([
            'status' => 'gugur',
            'catatan' => 'Tidak melakukan daftar ulang sampai batas tanggal (data contoh).',
        ]);
    }
}
