<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Skripsi;
use App\Models\SkripsiBimbingan;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Models\Wisuda;
use App\Models\WisudaPeserta;
use App\Models\Yudisium;
use Illuminate\Database\Seeder;

class SkripsiYudisiumSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin.akademik@kampus.test')->first()
            ?? User::where('email', 'superadmin@kampus.test')->first();
        $tahun = TahunAkademik::where('is_aktif', true)->first()
            ?? TahunAkademik::first();

        if ($tahun === null) {
            return;
        }

        $pembimbingTi = Dosen::where('nidn', '0512038501')->first();
        $pembimbingTi2 = Dosen::where('nidn', '0521069002')->first();
        $pembimbingSi = Dosen::where('nidn', '0508128803')->first();
        $pengujiSi = Dosen::where('nidn', '0515048904')->first();

        $mhsTi1 = Mahasiswa::where('nim', '2023TI001')->first();
        $mhsTi2 = Mahasiswa::where('nim', '2023TI002')->first();
        $mhsTi4 = Mahasiswa::where('nim', '2023TI004')->first();
        $mhsSi3 = Mahasiswa::where('nim', '2023SI003')->first();

        // Skripsi selesai (nilai sudah masuk, punya berita acara).
        if ($mhsTi1 && $pembimbingTi) {
            $skripsi = Skripsi::firstOrCreate(
                ['mahasiswa_id' => $mhsTi1->id, 'tahun_akademik_id' => $tahun->id],
                [
                    'judul' => 'Sistem Informasi Pemantauan Akademik Berbasis Web',
                    'judul_en' => 'Web-Based Academic Monitoring Information System',
                    'bidang' => 'Sistem Informasi',
                    'dosen_pembimbing1_id' => $pembimbingTi->id,
                    'dosen_pembimbing2_id' => $pembimbingTi2?->id,
                    'dosen_penguji1_id' => $pembimbingSi?->id,
                    'status' => 'selesai',
                    'tanggal_pengajuan' => '2026-09-10',
                    'tanggal_acc_judul' => '2026-09-20',
                    'tanggal_sidang' => '2026-12-10',
                    'jam_sidang' => '09:00',
                    'ruang_sidang' => 'Ruang Sidang TI 1',
                    'nilai_akhir' => 88,
                    'nilai_huruf' => 'A',
                    'catatan' => 'Revisi final sudah diterima.',
                    'token_verifikasi' => 'contoh-token-skripsi-selesai-0000000000000001',
                    'created_by' => $mhsTi1->user_id ?? $admin?->id,
                ],
            );

            $daftarSyarat = ['Kartu bimbingan', 'Naskah skripsi', 'Bebas pustaka', 'Bebas keuangan'];
            foreach ($daftarSyarat as $nama) {
                $skripsi->persyaratan()->firstOrCreate(
                    ['nama' => $nama],
                    ['terpenuhi' => true, 'dicentang_oleh_id' => $admin?->id, 'dicentang_at' => now()],
                );
            }

            SkripsiBimbingan::firstOrCreate(
                ['skripsi_id' => $skripsi->id, 'bab_topik' => 'Bab 1-3'],
                [
                    'dosen_id' => $pembimbingTi->id,
                    'tanggal' => '2026-10-05',
                    'catatan_mahasiswa' => 'Konsultasi latar belakang dan metodologi.',
                    'catatan_dosen' => 'Lanjutkan ke perancangan.',
                    'status' => 'disetujui',
                ],
            );
            SkripsiBimbingan::firstOrCreate(
                ['skripsi_id' => $skripsi->id, 'bab_topik' => 'Bab 4-5'],
                [
                    'dosen_id' => $pembimbingTi->id,
                    'tanggal' => '2026-11-02',
                    'catatan_mahasiswa' => 'Konsultasi hasil pengujian.',
                    'status' => 'menunggu',
                ],
            );
        }

        // Skripsi berstatus sidang (sudah dijadwalkan).
        if ($mhsTi2 && $pembimbingTi) {
            $skripsi = Skripsi::firstOrCreate(
                ['mahasiswa_id' => $mhsTi2->id, 'tahun_akademik_id' => $tahun->id],
                [
                    'judul' => 'Aplikasi Pengelolaan Inventaris Laboratorium Komputer',
                    'bidang' => 'Rekayasa Perangkat Lunak',
                    'dosen_pembimbing1_id' => $pembimbingTi->id,
                    'dosen_penguji1_id' => $pembimbingTi2?->id,
                    'status' => 'sidang',
                    'tanggal_pengajuan' => '2026-09-15',
                    'tanggal_acc_judul' => '2026-09-25',
                    'tanggal_sidang' => '2027-01-15',
                    'jam_sidang' => '10:00',
                    'ruang_sidang' => 'Ruang Sidang TI 2',
                    'token_verifikasi' => 'contoh-token-skripsi-sidang-0000000000000002',
                    'created_by' => $mhsTi2->user_id ?? $admin?->id,
                ],
            );

            foreach (['Kartu bimbingan', 'Naskah skripsi', 'Bebas pustaka', 'Bebas keuangan'] as $nama) {
                $skripsi->persyaratan()->firstOrCreate(['nama' => $nama], ['terpenuhi' => false]);
            }
        }

        // Skripsi berstatus diajukan.
        if ($mhsTi4) {
            Skripsi::firstOrCreate(
                ['mahasiswa_id' => $mhsTi4->id, 'tahun_akademik_id' => $tahun->id],
                [
                    'judul' => 'Rancang Bangun Sistem Rekomendasi Mata Kuliah Pilihan',
                    'bidang' => 'Kecerdasan Buatan',
                    'status' => 'diajukan',
                    'tanggal_pengajuan' => '2026-12-01',
                    'created_by' => $mhsTi4->user_id ?? $admin?->id,
                ],
            );
        }

        // Skripsi selesai + yudisium lulus + peserta wisuda.
        if ($mhsSi3 && $pembimbingSi) {
            $skripsi = Skripsi::firstOrCreate(
                ['mahasiswa_id' => $mhsSi3->id, 'tahun_akademik_id' => $tahun->id],
                [
                    'judul' => 'Perancangan Sistem Informasi Layanan Akademik Terpadu',
                    'bidang' => 'Sistem Informasi',
                    'dosen_pembimbing1_id' => $pembimbingSi->id,
                    'dosen_penguji1_id' => $pengujiSi?->id,
                    'status' => 'selesai',
                    'tanggal_pengajuan' => '2026-08-01',
                    'tanggal_acc_judul' => '2026-08-10',
                    'tanggal_sidang' => '2026-11-20',
                    'jam_sidang' => '13:00',
                    'ruang_sidang' => 'Ruang Sidang SI 1',
                    'nilai_akhir' => 90,
                    'nilai_huruf' => 'A',
                    'token_verifikasi' => 'contoh-token-skripsi-selesai-0000000000000003',
                    'created_by' => $mhsSi3->user_id ?? $admin?->id,
                ],
            );

            Yudisium::firstOrCreate(
                ['mahasiswa_id' => $mhsSi3->id, 'periode' => 'Yudisium Periode I 2026'],
                [
                    'tahun_akademik_id' => $tahun->id,
                    'tanggal_daftar' => '2026-11-25',
                    'tanggal_yudisium' => '2026-12-05',
                    'status' => 'lulus_yudisium',
                    'ipk' => 3.75,
                    'total_sks' => 144,
                    'catatan' => 'Lulus yudisium dengan predikat sangat memuaskan.',
                    'diproses_oleh_id' => $admin?->id,
                    'nomor_ijazah' => 'IJZ/2026/0001',
                    'tanggal_ijazah' => '2026-12-10',
                    'gelar' => 'Sarjana Komputer (S.Kom.)',
                    'nomor_sk' => 'SK/120/YUDISIUM/2026',
                    'token_verifikasi' => 'contoh-token-yudisium-lulus-0000000000000000001',
                ],
            );

            $wisuda = Wisuda::firstOrCreate(
                ['tahun_wisuda' => 2026],
                [
                    'tanggal_wisuda' => '2027-02-20',
                    'lokasi' => 'Auditorium Kampus Utama',
                    'kuota' => 100,
                    'biaya' => 750000,
                    'keterangan' => 'Wisuda periode pertama tahun akademik 2026/2027.',
                ],
            );

            WisudaPeserta::firstOrCreate(
                ['wisuda_id' => $wisuda->id, 'mahasiswa_id' => $mhsSi3->id],
                [
                    'tanggal_daftar' => '2026-12-12',
                    'status' => 'lunas',
                    'jumlah_tamu' => 2,
                    'catatan' => 'Pendaftaran melalui biro akademik.',
                ],
            );

            unset($skripsi);
        }
    }
}
