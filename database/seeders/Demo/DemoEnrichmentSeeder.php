<?php

namespace Database\Seeders\Demo;

use App\Models\AmiAudit;
use App\Models\AnggotaPerpustakaan;
use App\Models\Aset;
use App\Models\BkdKegiatan;
use App\Models\Buku;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\KomponenNilai;
use App\Models\KomponenNilaiCpmk;
use App\Models\KuotaPmbProdi;
use App\Models\LkdKegiatan;
use App\Models\LmsNilaiPemetaan;
use App\Models\MataKuliah;
use App\Models\MbkmKonversi;
use App\Models\MbkmPendaftar;
use App\Models\MutasiAset;
use App\Models\Nilai;
use App\Models\NotifikasiPerpustakaan;
use App\Models\ObeCpmk;
use App\Models\PembayaranDendaPerpustakaan;
use App\Models\Peminjaman;
use App\Models\Pengumuman;
use App\Models\PengumumanTarget;
use App\Models\Prodi;
use App\Models\ReservasiPerpustakaan;
use App\Models\RevisiNilai;
use App\Models\Surat;
use App\Models\SuratAuditLog;
use App\Models\SuratRevisi;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoEnrichmentSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@kampus.test')->first() ?? User::first();

        // Surat audit log
        foreach (Surat::orderBy('id')->take(5)->get() as $surat) {
            SuratAuditLog::firstOrCreate(
                ['surat_id' => $surat->id, 'aksi' => 'dibuat'],
                ['user_id' => $admin?->id, 'keterangan' => 'Surat dibuat.'],
            );
        }

        // Mutasi aset
        foreach (Aset::orderBy('id')->take(3)->get() as $aset) {
            MutasiAset::firstOrCreate(
                ['aset_id' => $aset->id, 'lokasi_tujuan' => 'Ruang Demo'],
                [
                    'lokasi_asal' => $aset->lokasi ?? 'Gudang',
                    'penanggung_jawab_asal' => 'Admin',
                    'penanggung_jawab_tujuan' => 'Operator',
                    'tanggal' => now()->toDateString(),
                    'keterangan' => 'Mutasi demo.',
                    'user_id' => $admin?->id,
                ],
            );
        }

        // Notifikasi perpustakaan
        foreach (AnggotaPerpustakaan::orderBy('id')->take(5)->get() as $anggota) {
            NotifikasiPerpustakaan::firstOrCreate(
                ['anggota_id' => $anggota->id, 'jenis' => 'info'],
                [
                    'judul' => 'Pemberitahuan Perpustakaan',
                    'pesan' => 'Buku baru tersedia.',
                ],
            );
        }

        // Reservasi perpustakaan
        $buku = Buku::orderBy('id')->first();
        $anggota = AnggotaPerpustakaan::orderBy('id')->first();
        if ($buku && $anggota) {
            ReservasiPerpustakaan::firstOrCreate(
                ['buku_id' => $buku->id, 'anggota_id' => $anggota->id],
                [
                    'status' => 'menunggu',
                    'tanggal_reservasi' => now()->toDateString(),
                ],
            );
        }

        // Pembayaran denda perpustakaan
        $pinjam = Peminjaman::orderBy('id')->first();
        if ($pinjam && $anggota) {
            PembayaranDendaPerpustakaan::firstOrCreate(
                ['peminjaman_id' => $pinjam->id],
                [
                    'anggota_id' => $anggota->id,
                    'jumlah' => 5000,
                    'metode' => 'tunai',
                    'tanggal_bayar' => now()->toDateString(),
                    'diterima_oleh_id' => $admin?->id,
                ],
            );
        }

        // Komponen nilai CPMK
        $kn = KomponenNilai::orderBy('id')->first();
        $cpmk = ObeCpmk::orderBy('id')->first();
        if ($kn && $cpmk) {
            KomponenNilaiCpmk::firstOrCreate(
                ['komponen_nilai_id' => $kn->id, 'cpmk_id' => $cpmk->id],
                ['bobot' => 100],
            );
        }

        // Revisi nilai
        $nilai = Nilai::orderBy('id')->first();
        if ($nilai) {
            RevisiNilai::firstOrCreate(
                ['nilai_id' => $nilai->id],
                [
                    'nilai_lama' => $nilai->nilai ?? 70,
                    'nilai_baru' => 80,
                    'alasan' => 'Koreksi input.',
                    'diminta_oleh_id' => $admin?->id,
                    'status' => 'disetujui',
                    'diproses_at' => now(),
                ],
            );
        }

        // LMS nilai pemetaan
        $kelas = Kelas::orderBy('id')->first();
        $kn = KomponenNilai::orderBy('id')->first();
        if ($kelas && $kn) {
            LmsNilaiPemetaan::firstOrCreate(
                ['kelas_id' => $kelas->id, 'komponen_nilai_id' => $kn->id],
                [
                    'sumber' => 'tugas',
                    'bobot_tugas' => 50,
                    'bobot_kuis' => 50,
                    'created_by' => $admin?->id,
                ],
            );
        }

        // Kuota PMB prodi
        foreach (Prodi::orderBy('id')->take(3)->get() as $p) {
            KuotaPmbProdi::firstOrCreate(
                ['prodi_id' => $p->id],
                ['daya_tampung' => 120, 'kuota' => 100],
            );
        }

        // Pengumuman target
        $peng = Pengumuman::orderBy('id')->first();
        if ($peng) {
            PengumumanTarget::firstOrCreate(
                ['pengumuman_id' => $peng->id, 'jenis' => 'semua'],
                ['target_id' => null, 'peran' => null],
            );
        }

        // Surat revisi
        $surat = Surat::orderBy('id')->first();
        if ($surat) {
            SuratRevisi::firstOrCreate(
                ['surat_id' => $surat->id, 'versi' => 1],
                [
                    'user_id' => $admin?->id,
                    'perubahan' => 'Versi awal.',
                    'catatan' => 'Demo revisi.',
                ],
            );
        }

        // AMI audit
        AmiAudit::firstOrCreate(
            ['nama' => 'Audit Mutu Internal Demo'],
            [
                'tahun' => 2026,
                'tanggal_mulai' => '2026-03-01',
                'tanggal_selesai' => '2026-03-31',
                'status' => 'selesai',
                'auditor' => 'Tim Auditor Demo',
            ],
        );

        // MBKM konversi
        $pendaftar = MbkmPendaftar::orderBy('id')->first();
        $mk = MataKuliah::orderBy('id')->first();
        if ($pendaftar && $mk) {
            MbkmKonversi::firstOrCreate(
                ['pendaftar_id' => $pendaftar->id, 'mata_kuliah_id' => $mk->id],
                ['sks' => 3, 'nilai_angka' => 85, 'nilai_huruf' => 'A', 'status' => 'disetujui', 'disahkan_oleh_id' => $admin?->id, 'disahkan_at' => now()],
            );
        }

        // LKD/BKD kegiatan
        $dosen = Dosen::orderBy('id')->first();
        $ta = TahunAkademik::where('is_aktif', true)->first() ?? TahunAkademik::first();
        if ($dosen && $ta) {
            LkdKegiatan::firstOrCreate(
                ['dosen_id' => $dosen->id, 'judul' => 'Kegiatan LKD Demo'],
                ['tahun_akademik_id' => $ta->id, 'jenis' => 'penelitian', 'peran' => 'ketua', 'jumlah_sks' => 3],
            );
            BkdKegiatan::firstOrCreate(
                ['dosen_id' => $dosen->id, 'judul' => 'Kegiatan BKD Demo'],
                ['tahun_akademik_id' => $ta->id, 'jenis' => 'pengabdian', 'peran' => 'anggota', 'jumlah_sks' => 2],
            );
        }
    }
}
