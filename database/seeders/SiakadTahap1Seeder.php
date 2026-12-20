<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\CutiAkademik;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use App\Models\PengaturanSistem;
use App\Models\RevisiNilai;
use App\Models\RiwayatStatusMahasiswa;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\RekapPresensiService;
use Illuminate\Database\Seeder;

class SiakadTahap1Seeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin.akademik@kampus.test')->first()
            ?? User::where('email', 'superadmin@kampus.test')->first();
        $dosen = User::where('email', 'dosen@kampus.test')->first();
        $tahunAktif = TahunAkademik::where('is_aktif', true)->first();
        $tahunLalu = TahunAkademik::where('tahun', '2025/2026')->where('semester', 'genap')->first();

        // Pastikan ambang kehadiran minimal terisi.
        $pengaturan = PengaturanSistem::aktif();
        if ($pengaturan->kehadiran_minimal === null) {
            $pengaturan->update(['kehadiran_minimal' => 75]);
        }

        // Nilai semester lalu dianggap final dan terkunci (contoh data lama setelah migrasi).
        Kelas::query()
            ->when($tahunLalu, fn ($query) => $query->where('tahun_akademik_id', $tahunLalu->id))
            ->whereHas('nilai')
            ->update([
                'status_nilai' => 'disahkan',
                'nilai_disahkan_at' => now()->subMonths(4),
                'nilai_disahkan_oleh_id' => $admin?->id,
            ]);

        // Riwayat status contoh untuk mahasiswa cuti/lulus/DO.
        $riwayatContoh = [
            ['nim' => '2023TI003', 'status' => 'cuti', 'mulai' => '2026-09-01', 'selesai' => '2027-01-31', 'alasan' => 'Cuti akademik semester ganjil 2026/2027.', 'sk' => 'SK/001/CUTI/2026'],
            ['nim' => '2023SI005', 'status' => 'cuti', 'mulai' => '2026-09-01', 'selesai' => '2027-01-31', 'alasan' => 'Cuti akademik alasan keluarga.', 'sk' => 'SK/002/CUTI/2026'],
            ['nim' => '2023SI003', 'status' => 'lulus', 'mulai' => '2026-08-20', 'selesai' => null, 'alasan' => 'Lulus yudisium.', 'sk' => 'SK/003/LULUS/2026'],
            ['nim' => '2022MJ005', 'status' => 'doa', 'mulai' => '2026-08-01', 'selesai' => null, 'alasan' => 'Drop out sesuai keputusan akademik.', 'sk' => 'SK/004/DO/2026'],
        ];

        foreach ($riwayatContoh as $baris) {
            $mahasiswa = Mahasiswa::where('nim', $baris['nim'])->first();

            if (! $mahasiswa) {
                continue;
            }

            RiwayatStatusMahasiswa::firstOrCreate(
                [
                    'mahasiswa_id' => $mahasiswa->id,
                    'status' => $baris['status'],
                    'tanggal_mulai' => $baris['mulai'],
                ],
                [
                    'tanggal_selesai' => $baris['selesai'],
                    'alasan' => $baris['alasan'],
                    'nomor_sk' => $baris['sk'],
                    'user_id' => $admin?->id,
                ],
            );
        }

        // Cuti akademik contoh: satu disetujui, satu masih diajukan.
        if ($tahunAktif !== null) {
            $mhsCuti = Mahasiswa::where('nim', '2023TI003')->first();

            if ($mhsCuti) {
                CutiAkademik::updateOrCreate(
                    ['mahasiswa_id' => $mhsCuti->id, 'tahun_akademik_id' => $tahunAktif->id],
                    [
                        'semester' => $tahunAktif->semester,
                        'tanggal_mulai' => '2026-09-01',
                        'tanggal_selesai' => '2027-01-31',
                        'alasan' => 'Cuti akademik semester ganjil 2026/2027.',
                        'nomor_sk' => 'SK/001/CUTI/2026',
                        'status' => 'disetujui',
                        'diajukan_oleh_id' => $mhsCuti->user_id ?? $admin?->id,
                        'diproses_oleh_id' => $admin?->id,
                        'diproses_at' => now()->subMonths(3),
                    ],
                );
            }

            $mhsAjukan = Mahasiswa::where('nim', '2023TI004')->first();

            if ($mhsAjukan) {
                CutiAkademik::updateOrCreate(
                    ['mahasiswa_id' => $mhsAjukan->id, 'tahun_akademik_id' => $tahunAktif->id],
                    [
                        'semester' => $tahunAktif->semester,
                        'tanggal_mulai' => '2027-02-01',
                        'tanggal_selesai' => '2027-07-31',
                        'alasan' => 'Pengajuan cuti untuk kegiatan magang industri.',
                        'status' => 'diajukan',
                        'diajukan_oleh_id' => $admin?->id,
                    ],
                );
            }
        }

        // Presensi contoh semester berjalan (kelas TI301 A).
        if ($tahunAktif !== null) {
            $kelasAktif = Kelas::query()
                ->where('tahun_akademik_id', $tahunAktif->id)
                ->where('kode_kelas', 'A')
                ->whereHas('mataKuliah', fn ($query) => $query->where('kode', 'TI301'))
                ->first();

            if ($kelasAktif) {
                $mhsAktif = Mahasiswa::where('nim', '2023TI001')->first();

                if ($mhsAktif) {
                    $statusPerPertemuan = [1 => 'hadir', 2 => 'hadir', 3 => 'izin', 4 => 'alfa'];

                    foreach ($statusPerPertemuan as $pertemuan => $status) {
                        Absensi::updateOrCreate(
                            [
                                'kelas_id' => $kelasAktif->id,
                                'mahasiswa_id' => $mhsAktif->id,
                                'pertemuan' => $pertemuan,
                            ],
                            ['status' => $status, 'dicatat_oleh_id' => $dosen?->id],
                        );
                    }
                }

                app(RekapPresensiService::class)->perbaruiFlagKelas($kelasAktif);
            }
        }

        // Contoh revisi nilai: satu disetujui (audit), satu menunggu persetujuan.
        $nilaiLama = $this->nilaiUntuk('2023TI001', 'TI201', 'Tugas');

        if ($nilaiLama !== null) {
            $revisi = RevisiNilai::firstOrCreate(
                ['nilai_id' => $nilaiLama->id, 'status' => 'disetujui'],
                [
                    'nilai_lama' => (float) $nilaiLama->nilai,
                    'nilai_baru' => 86,
                    'alasan' => 'Koreksi bobot tugas setelah verifikasi lembar jawaban.',
                    'diminta_oleh_id' => $dosen?->id,
                    'disetujui_oleh_id' => $admin?->id,
                    'diproses_at' => now()->subMonths(2),
                    'catatan' => 'Disetujui sesuai bukti tugas.',
                ],
            );

            if ($revisi->wasRecentlyCreated) {
                $nilaiLama->update(['nilai' => 86]);
            }
        }

        $nilaiMenunggu = $this->nilaiUntuk('2023TI002', 'TI201', 'UTS');

        if ($nilaiMenunggu !== null) {
            RevisiNilai::firstOrCreate(
                ['nilai_id' => $nilaiMenunggu->id, 'status' => 'diajukan'],
                [
                    'nilai_lama' => (float) $nilaiMenunggu->nilai,
                    'nilai_baru' => 75,
                    'alasan' => 'Salah input nilai UTS, seharusnya 75.',
                    'diminta_oleh_id' => $dosen?->id,
                ],
            );
        }
    }

    private function nilaiUntuk(string $nim, string $kodeMk, string $namaKomponen): ?Nilai
    {
        $mahasiswa = Mahasiswa::where('nim', $nim)->first();

        if ($mahasiswa === null) {
            return null;
        }

        return Nilai::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->whereHas('komponenNilai', fn ($query) => $query
                ->where('nama', $namaKomponen)
                ->whereHas('kelas', fn ($sub) => $sub
                    ->whereHas('mataKuliah', fn ($mk) => $mk->where('kode', $kodeMk))))
            ->orderBy('id')
            ->first();
    }
}
