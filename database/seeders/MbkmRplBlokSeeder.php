<?php

namespace Database\Seeders;

use App\Models\BlokAkademik;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\MbkmAktivitas;
use App\Models\MbkmPendaftar;
use App\Models\MbkmProgram;
use App\Models\RplMataKuliah;
use App\Models\RplPengajuan;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Database\Seeder;

class MbkmRplBlokSeeder extends Seeder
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

        $dosen = Dosen::where('nidn', '0512038501')->first()
            ?? Dosen::first();

        // Blok akademik untuk tahun akademik aktif.
        BlokAkademik::updateOrCreate(
            ['tahun_akademik_id' => $tahun->id, 'urutan' => 1],
            [
                'nama' => 'Blok 1',
                'tanggal_mulai' => $tahun->tanggal_mulai?->toDateString() ?? '2026-09-01',
                'tanggal_selesai' => $tahun->tanggal_selesai?->toDateString() ?? '2027-01-31',
                'tanggal_krs_mulai' => $tahun->krs_mulai_at?->toDateTimeString() ?? '2026-08-15 08:00:00',
                'tanggal_krs_selesai' => $tahun->krs_selesai_at?->toDateTimeString() ?? '2026-09-15 23:59:00',
                'tanggal_nilai_selesai' => $tahun->nilai_sah_at?->toDateString() ?? '2027-01-20',
            ],
        );

        // Program MBKM dengan satu peserta berjalan.
        $program = MbkmProgram::updateOrCreate(
            ['nama' => 'Magang Industri Merdeka Batch 1', 'tahun_akademik_id' => $tahun->id],
            [
                'jenis' => 'magang',
                'mitra' => 'PT Teknologi Nusantara',
                'deskripsi' => 'Program magang mahasiswa di industri mitra selama satu semester.',
                'semester' => $tahun->semester,
                'sks_akui' => 6,
                'kuota' => 10,
                'tanggal_mulai' => '2026-09-15',
                'tanggal_selesai' => '2026-12-31',
                'status' => 'buka',
                'created_by' => $admin?->id,
            ],
        );

        $mhsMbkm = Mahasiswa::where('nim', '2023TI001')->first();

        if ($mhsMbkm) {
            $pendaftar = MbkmPendaftar::firstOrCreate(
                ['program_id' => $program->id, 'mahasiswa_id' => $mhsMbkm->id],
                [
                    'tanggal_daftar' => '2026-09-01',
                    'status' => 'berjalan',
                    'dosen_pembimbing_id' => $dosen?->id,
                    'token_verifikasi' => 'contoh-token-mbkm-berjalan-0000000000000001',
                ],
            );

            MbkmAktivitas::firstOrCreate(
                ['pendaftar_id' => $pendaftar->id, 'judul' => 'Orientasi dan onboarding mitra'],
                [
                    'tanggal' => '2026-09-18',
                    'deskripsi' => 'Pengenalan budaya kerja dan penentuan proyek magang.',
                    'catatan_dosen' => 'Aktif mengikuti kegiatan, lanjutkan laporan mingguan.',
                ],
            );
        }

        // Satu pengajuan RPL.
        $mhsRpl = Mahasiswa::where('nim', '2023TI004')->first();
        $mataKuliah = $mhsRpl
            ? MataKuliah::where('prodi_id', $mhsRpl->prodi_id)->orderBy('kode')->first()
            : null;

        if ($mhsRpl && $mataKuliah && RplPengajuan::where('mahasiswa_id', $mhsRpl->id)->doesntExist()) {
            $pengajuan = RplPengajuan::create([
                'mahasiswa_id' => $mhsRpl->id,
                'tanggal_pengajuan' => '2026-10-05',
                'status' => 'diajukan',
                'catatan' => 'Sertifikat pelatihan dan pengalaman kerja bidang terkait.',
                'token_verifikasi' => 'contoh-token-rpl-contoh-00000000000000000001',
            ]);

            RplMataKuliah::create([
                'pengajuan_id' => $pengajuan->id,
                'mata_kuliah_id' => $mataKuliah->id,
                'sks' => $mataKuliah->sks,
                'dasar_usulan' => 'Sertifikat kompetensi dan portofolio proyek.',
            ]);
        }
    }
}
