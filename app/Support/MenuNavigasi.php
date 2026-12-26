<?php

namespace App\Support;

use App\Models\Fakultas;
use App\Models\PengaturanSistem;
use App\Models\User;

/**
 * Susunan modul menu sidebar/drawer berdasarkan fungsi halaman.
 * Satu halaman hanya muncul di satu modul.
 */
class MenuNavigasi
{
    /**
     * @var array<string, array<int, string>>
     */
    private const IKON = [
        'dasbor' => [
            'M3 10.5 12 3l9 7.5',
            'M5.25 9.75V21h13.5V9.75',
        ],
        'master' => [
            'M4 6c0-1.66 3.58-3 8-3s8 1.34 8 3-3.58 3-8 3-8-1.34-8-3Z',
            'M4 6v6c0 1.66 3.58 3 8 3s8-1.34 8-3V6',
            'M4 12v6c0 1.66 3.58 3 8 3s8-1.34 8-3v-6',
        ],
        'siakad' => [
            'M22 10 12 5 2 10l10 5 10-5Z',
            'M6 12.5V17c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5',
        ],
        'keuangan' => [
            'M3 7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z',
            'M16 12h5',
            'M7 12h.01',
        ],
        'sdm' => [
            'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2',
            'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
            'M22 21v-2a4 4 0 0 0-3-3.87',
            'M16 3.13a4 4 0 0 1 0 7.75',
        ],
        'pmb' => [
            'M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9',
            'M13.73 21a2 2 0 0 1-3.46 0',
        ],
        'penunjang' => [
            'M4 19.5A2.5 2.5 0 0 1 6.5 17H20',
            'M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z',
        ],
        'spmi' => [
            'M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z',
            'm9 12 2 2 4-4',
        ],
        'pddikti' => [
            'M12 16V4',
            'm7 9 5-5 5 5',
            'M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3',
        ],
        'website' => [
            'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Z',
            'M3 12h18',
            'M12 3c2.5 2.5 3.5 5.5 3.5 9s-1 6.5-3.5 9c-2.5-2.5-3.5-5.5-3.5-9s1-6.5 3.5-9Z',
        ],
        'akun' => [
            'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2',
            'M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
        ],
        'lms' => [
            'M4 19.5A2.5 2.5 0 0 1 6.5 17H20',
            'M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z',
        ],
    ];

    /**
     * @return array<int, array{
     *     kunci:string,
     *     label:string,
     *     ikon:array<int, string>,
     *     segera:bool,
     *     langsung:bool,
     *     items:array<int, array{label:string, rute:string, aktif:string|array<int, string>, baru_tab?:bool}>
     * }>
     */
    public static function untuk(?User $pengguna): array
    {
        if ($pengguna === null) {
            return [];
        }

        $modul = [];

        $modul[] = self::modul('dasbor', 'Dasbor', [
            ['label' => 'Dasbor', 'rute' => 'dashboard', 'aktif' => 'dashboard'],
        ], ['langsung' => true]);

        $master = [];

        if ($pengguna->bisaMelihatMasterData()) {
            if (Fakultas::ada()) {
                $master[] = ['label' => 'Fakultas', 'rute' => 'fakultas.index', 'aktif' => 'fakultas.*'];
            }

            $master = array_merge($master, [
                ['label' => 'Program Studi', 'rute' => 'prodi.index', 'aktif' => 'prodi.*'],
                ['label' => 'Tahun Akademik', 'rute' => 'tahun-akademik.index', 'aktif' => 'tahun-akademik.*'],
                ['label' => 'Mahasiswa', 'rute' => 'mahasiswa.index', 'aktif' => 'mahasiswa.*'],
                ['label' => 'Dosen', 'rute' => 'dosen.index', 'aktif' => 'dosen.*'],
                ['label' => 'Mata Kuliah', 'rute' => 'mata-kuliah.index', 'aktif' => 'mata-kuliah.*'],
            ]);

            if ($pengguna->isAdminAkademik()) {
                $master[] = ['label' => 'Impor Data', 'rute' => 'master.impor.index', 'aktif' => 'master.impor.*'];
            }
        }

        if ($master !== []) {
            $modul[] = self::modul('master', 'Master Data', $master);
        }

        $siakad = [];

        if ($pengguna->isAdminAkademik() || $pengguna->isOperatorProdi()) {
            $siakad[] = ['label' => 'Kurikulum', 'rute' => 'kurikulum.index', 'aktif' => ['kurikulum.*']];
            $siakad[] = ['label' => 'Kelas Kuliah', 'rute' => 'kelas.index', 'aktif' => ['kelas.*', 'absensi.*', 'nilai.*', 'rekap-presensi.*']];
            $siakad[] = ['label' => 'Persetujuan KRS', 'rute' => 'persetujuan-krs.index', 'aktif' => ['persetujuan-krs.*']];
            $siakad[] = ['label' => 'Catatan Perwalian', 'rute' => 'perwalian.index', 'aktif' => ['perwalian.*']];
            $siakad[] = ['label' => 'Pemantauan KRS', 'rute' => 'pemantauan-krs.index', 'aktif' => ['pemantauan-krs.*']];
            $siakad[] = ['label' => 'Revisi Nilai', 'rute' => 'revisi-nilai.index', 'aktif' => ['revisi-nilai.*']];
            $siakad[] = ['label' => 'Cuti Akademik', 'rute' => 'cuti-akademik.index', 'aktif' => ['cuti-akademik.*']];
            $siakad[] = ['label' => 'Mahasiswa Pindahan', 'rute' => 'pindahan.index', 'aktif' => ['pindahan.*']];
            $siakad[] = ['label' => 'Laporan Pindahan', 'rute' => 'pindahan.laporan', 'aktif' => ['pindahan.laporan', 'pindahan.laporan.*']];
            $siakad[] = ['label' => 'Riwayat Status', 'rute' => 'riwayat-status.index', 'aktif' => ['riwayat-status.*']];
            $siakad[] = ['label' => 'Skripsi / Tugas Akhir', 'rute' => 'skripsi.index', 'aktif' => ['skripsi.*']];
            $siakad[] = ['label' => 'Repositori TA', 'rute' => 'repositori.admin.index', 'aktif' => ['repositori.*']];
            $siakad[] = ['label' => 'OBE', 'rute' => 'obe.cpl.index', 'aktif' => ['obe.*']];
            $siakad[] = ['label' => 'Yudisium', 'rute' => 'yudisium.index', 'aktif' => ['yudisium.*']];
            $siakad[] = ['label' => 'Laporan Skripsi & Yudisium', 'rute' => 'laporan-akademik.index', 'aktif' => ['laporan-akademik.*']];
            $siakad[] = ['label' => 'Laporan Pengajaran', 'rute' => 'laporan-pengajar.index', 'aktif' => ['laporan-pengajar.index']];
            $siakad[] = ['label' => 'Lembar BKD dan LKD', 'rute' => 'bkd.lembar', 'aktif' => ['bkd.lembar', 'bkd.lembar.*']];
            $siakad[] = ['label' => 'Kegiatan BKD', 'rute' => 'bkd-kegiatan.index', 'aktif' => ['bkd-kegiatan.*']];
            $siakad[] = ['label' => 'Kegiatan LKD', 'rute' => 'bkd.lkd.index', 'aktif' => ['bkd.lkd.index', 'bkd.lkd.create', 'bkd.lkd.edit', 'bkd.lkd.store', 'bkd.lkd.update', 'bkd.lkd.destroy', 'bkd.lkd.buka-verifikasi']];
            $siakad[] = ['label' => 'Rekap BKD', 'rute' => 'bkd.rekap', 'aktif' => ['bkd.rekap', 'bkd.rekap.*']];
            if ($pengguna->isAdminSdm()) {
                $siakad[] = ['label' => 'Verifikasi LKD', 'rute' => 'bkd.lkd.verifikasi.index', 'aktif' => ['bkd.lkd.verifikasi.*', 'bkd.lkd.verifikasi']];
            }
        }

        if ($pengguna->isAdminSdm() && ! $pengguna->isAdminAkademik() && ! $pengguna->isOperatorProdi()) {
            $siakad[] = ['label' => 'Laporan Pengajaran', 'rute' => 'laporan-pengajar.index', 'aktif' => ['laporan-pengajar.index']];
            $siakad[] = ['label' => 'Lembar BKD dan LKD', 'rute' => 'bkd.lembar', 'aktif' => ['bkd.lembar', 'bkd.lembar.*']];
            $siakad[] = ['label' => 'Kegiatan BKD', 'rute' => 'bkd-kegiatan.index', 'aktif' => ['bkd-kegiatan.*']];
            $siakad[] = ['label' => 'Kegiatan LKD', 'rute' => 'bkd.lkd.index', 'aktif' => ['bkd.lkd.index', 'bkd.lkd.create', 'bkd.lkd.edit', 'bkd.lkd.store', 'bkd.lkd.update', 'bkd.lkd.destroy', 'bkd.lkd.buka-verifikasi']];
            $siakad[] = ['label' => 'Rekap BKD', 'rute' => 'bkd.rekap', 'aktif' => ['bkd.rekap', 'bkd.rekap.*']];
            $siakad[] = ['label' => 'Verifikasi LKD', 'rute' => 'bkd.lkd.verifikasi.index', 'aktif' => ['bkd.lkd.verifikasi.*', 'bkd.lkd.verifikasi']];
        }

        if ($pengguna->isAdminAkademik()) {
            $siakad[] = ['label' => 'Wisuda', 'rute' => 'wisuda.index', 'aktif' => ['wisuda.*']];
            $siakad[] = ['label' => 'MBKM', 'rute' => 'mbkm.index', 'aktif' => ['mbkm.*']];
            $siakad[] = ['label' => 'RPL', 'rute' => 'rpl.index', 'aktif' => ['rpl.*']];
            $siakad[] = ['label' => 'Blok Akademik', 'rute' => 'blok-akademik.index', 'aktif' => ['blok-akademik.*']];
        }

        if ($pengguna->isDosen()) {
            $siakad[] = ['label' => 'Kelas Kuliah', 'rute' => 'kelas.index', 'aktif' => ['kelas.*', 'absensi.*', 'nilai.*', 'rekap-presensi.*']];
            $siakad[] = ['label' => 'Persetujuan KRS', 'rute' => 'persetujuan-krs.index', 'aktif' => ['persetujuan-krs.*']];
            $siakad[] = ['label' => 'Perwalian', 'rute' => 'perwalian.index', 'aktif' => ['perwalian.*']];
            $siakad[] = ['label' => 'Bimbingan Skripsi', 'rute' => 'skripsi.bimbingan.index', 'aktif' => ['skripsi.bimbingan.*', 'skripsi.show', 'skripsi.nilai']];
            $siakad[] = ['label' => 'Laporan Pengajaran Saya', 'rute' => 'laporan-pengajar.saya', 'aktif' => ['laporan-pengajar.saya']];
            $siakad[] = ['label' => 'Lembar BKD dan LKD', 'rute' => 'bkd.lembar', 'aktif' => ['bkd.lembar', 'bkd.lembar.*']];
            $siakad[] = ['label' => 'Kegiatan BKD', 'rute' => 'bkd-kegiatan.index', 'aktif' => ['bkd-kegiatan.*']];
            $siakad[] = ['label' => 'Kegiatan LKD', 'rute' => 'bkd.lkd.index', 'aktif' => ['bkd.lkd.index', 'bkd.lkd.create', 'bkd.lkd.edit', 'bkd.lkd.store', 'bkd.lkd.update', 'bkd.lkd.destroy']];
            $siakad[] = ['label' => 'MBKM', 'rute' => 'mbkm.index', 'aktif' => ['mbkm.*']];
            $siakad[] = ['label' => 'RPL', 'rute' => 'rpl.index', 'aktif' => ['rpl.*']];
            $siakad[] = ['label' => 'Blok Akademik', 'rute' => 'blok-akademik.index', 'aktif' => ['blok-akademik.*']];
            $siakad[] = ['label' => 'OBE', 'rute' => 'obe.rps.index', 'aktif' => ['obe.*']];
        }

        if ($pengguna->isMahasiswa()) {
            $siakad[] = ['label' => 'Kartu Rencana Studi', 'rute' => 'krs.index', 'aktif' => ['krs.*']];
            $siakad[] = ['label' => 'MBKM', 'rute' => 'mbkm.index', 'aktif' => ['mbkm.*']];
            $siakad[] = ['label' => 'RPL', 'rute' => 'rpl.index', 'aktif' => ['rpl.*']];
            $siakad[] = ['label' => 'Blok Akademik', 'rute' => 'blok-akademik.index', 'aktif' => ['blok-akademik.*']];
            $siakad[] = ['label' => 'Kartu Hasil Studi', 'rute' => 'khs.index', 'aktif' => ['khs.*']];
            $siakad[] = ['label' => 'Transkrip Akademik', 'rute' => 'transkrip.index', 'aktif' => ['transkrip.*']];
            $siakad[] = ['label' => 'Perwalian', 'rute' => 'perwalian.mahasiswa.index', 'aktif' => ['perwalian.mahasiswa.*', 'perwalian.catatan.*']];
            $siakad[] = ['label' => 'Cuti Akademik', 'rute' => 'cuti-akademik.index', 'aktif' => ['cuti-akademik.*']];
            $siakad[] = ['label' => 'Skripsi / Tugas Akhir', 'rute' => 'skripsi.index', 'aktif' => ['skripsi.*']];
            $siakad[] = ['label' => 'Repositori TA', 'rute' => 'repositori.index', 'aktif' => ['repositori.*']];
            if (PengaturanSistem::aktif()->obe_tampilkan_capaian_mahasiswa) {
                $siakad[] = ['label' => 'Capaian OBE', 'rute' => 'obe.capaian.mahasiswa', 'aktif' => ['obe.capaian.mahasiswa']];
            }
            $siakad[] = ['label' => 'Yudisium', 'rute' => 'yudisium.index', 'aktif' => ['yudisium.*']];
            $siakad[] = ['label' => 'Wisuda', 'rute' => 'wisuda.index', 'aktif' => ['wisuda.*']];
        }

        if ($pengguna->isAdminAkademik()) {
            $siakad[] = ['label' => 'Pengaturan Nilai', 'rute' => 'pengaturan-nilai.index', 'aktif' => ['pengaturan-nilai.*']];
        }

        if ($siakad !== []) {
            $modul[] = self::modul('siakad', 'SIAKAD', $siakad);
        }

        $lms = [];

        if ($pengguna->isMahasiswa()) {
            $lms[] = ['label' => 'Kelas Saya', 'rute' => 'lms.kelas.index', 'aktif' => ['lms.*']];
        } elseif ($pengguna->isDosen() || $pengguna->isAdminAkademik() || $pengguna->isOperatorProdi() || $pengguna->hasRole('super_admin')) {
            $lms[] = ['label' => 'Materi & Pengumuman', 'rute' => 'lms.kelas.index', 'aktif' => ['lms.*']];
        }

        if ($lms !== []) {
            $modul[] = self::modul('lms', 'LMS', $lms);
        }

        $keuangan = [];

        if ($pengguna->isAdminKeuangan()) {
            $keuangan[] = ['label' => 'Jenis Tagihan', 'rute' => 'keuangan.jenis-tagihan.index', 'aktif' => ['keuangan.jenis-tagihan.*']];
            $keuangan[] = ['label' => 'Tarif Tagihan', 'rute' => 'keuangan.tarif.index', 'aktif' => ['keuangan.tarif.*']];
            $keuangan[] = ['label' => 'Beasiswa', 'rute' => 'keuangan.beasiswa.index', 'aktif' => ['keuangan.beasiswa.*']];
            $keuangan[] = ['label' => 'Tagihan Mahasiswa', 'rute' => 'keuangan.tagihan.index', 'aktif' => ['keuangan.tagihan.*']];
            $keuangan[] = ['label' => 'Verifikasi Pembayaran', 'rute' => 'keuangan.pembayaran.index', 'aktif' => ['keuangan.pembayaran.index', 'keuangan.pembayaran.verifikasi', 'keuangan.pembayaran.tolak', 'keuangan.pembayaran.batalkan']];
            $keuangan[] = ['label' => 'Verifikasi QRIS', 'rute' => 'keuangan.pembayaran.qris', 'aktif' => ['keuangan.pembayaran.qris']];
            $keuangan[] = ['label' => 'Pengaturan QRIS', 'rute' => 'keuangan.qris.pengaturan', 'aktif' => ['keuangan.qris.*']];
            $keuangan[] = ['label' => 'Jurnal Umum', 'rute' => 'keuangan.jurnal.index', 'aktif' => ['keuangan.jurnal.*']];
            $keuangan[] = ['label' => 'Bagan Akun', 'rute' => 'keuangan.akun.index', 'aktif' => ['keuangan.akun.*']];
            $keuangan[] = ['label' => 'Neraca Saldo', 'rute' => 'keuangan.neraca.index', 'aktif' => ['keuangan.neraca.*']];
            $keuangan[] = ['label' => 'Rekap Penerimaan', 'rute' => 'keuangan.rekap.index', 'aktif' => ['keuangan.rekap.*']];
            $keuangan[] = ['label' => 'Tunggakan & Blokir', 'rute' => 'keuangan.tunggakan.index', 'aktif' => ['keuangan.tunggakan.*']];
            $keuangan[] = ['label' => 'Kuitansi', 'rute' => 'keuangan.kuitansi.index', 'aktif' => ['keuangan.kuitansi.*']];
            $keuangan[] = ['label' => 'Laporan Keuangan', 'rute' => 'keuangan.laporan.index', 'aktif' => ['keuangan.laporan.*']];
        } elseif ($pengguna->isOperatorProdi()) {
            $keuangan[] = ['label' => 'Tagihan Mahasiswa', 'rute' => 'keuangan.tagihan.index', 'aktif' => ['keuangan.tagihan.*']];
            $keuangan[] = ['label' => 'Pembayaran', 'rute' => 'keuangan.pembayaran.index', 'aktif' => ['keuangan.pembayaran.*']];
            $keuangan[] = ['label' => 'Tunggakan & Blokir', 'rute' => 'keuangan.tunggakan.index', 'aktif' => ['keuangan.tunggakan.*']];
            $keuangan[] = ['label' => 'Kuitansi', 'rute' => 'keuangan.kuitansi.index', 'aktif' => ['keuangan.kuitansi.*']];
            $keuangan[] = ['label' => 'Laporan Keuangan', 'rute' => 'keuangan.laporan.index', 'aktif' => ['keuangan.laporan.*']];
        }

        if ($pengguna->isMahasiswa()) {
            $keuangan[] = ['label' => 'Tagihan Saya', 'rute' => 'keuangan.tagihan-saya.index', 'aktif' => ['keuangan.tagihan-saya.*']];
            $keuangan[] = ['label' => 'Kuitansi Saya', 'rute' => 'keuangan.kuitansi-saya.index', 'aktif' => ['keuangan.kuitansi-saya.*']];
        }

        if ($keuangan !== []) {
            $modul[] = self::modul('keuangan', 'Keuangan', $keuangan);
        }

        $sdm = [];

        if ($pengguna->isAdminSdm()) {
            $sdm[] = ['label' => 'Unit Kerja', 'rute' => 'sdm.unit-kerja.index', 'aktif' => ['sdm.unit-kerja.*']];
            $sdm[] = ['label' => 'Jabatan', 'rute' => 'sdm.jabatan.index', 'aktif' => ['sdm.jabatan.*']];
            $sdm[] = ['label' => 'Data Pegawai', 'rute' => 'sdm.pegawai.index', 'aktif' => ['sdm.pegawai.*', 'sdm.riwayat-*']];
            $sdm[] = ['label' => 'Presensi', 'rute' => 'sdm.presensi.index', 'aktif' => ['sdm.presensi.*']];
            $sdm[] = ['label' => 'Cuti', 'rute' => 'sdm.cuti.index', 'aktif' => ['sdm.cuti.*', 'sdm.jenis-cuti.*', 'sdm.saldo-cuti.*']];
            $sdm[] = ['label' => 'Honor Mengajar', 'rute' => 'sdm.honor.index', 'aktif' => ['sdm.honor.*']];
        } elseif ($pengguna->isOperatorProdi()) {
            $sdm[] = ['label' => 'Data Pegawai', 'rute' => 'sdm.pegawai.index', 'aktif' => ['sdm.pegawai.*']];
            $sdm[] = ['label' => 'Presensi', 'rute' => 'sdm.presensi.index', 'aktif' => ['sdm.presensi.*']];
            $sdm[] = ['label' => 'Cuti', 'rute' => 'sdm.cuti.index', 'aktif' => ['sdm.cuti.*']];
            $sdm[] = ['label' => 'Honor Mengajar', 'rute' => 'sdm.honor.index', 'aktif' => ['sdm.honor.*']];
        } elseif ($pengguna->isDosen()) {
            $sdm[] = ['label' => 'Presensi Saya', 'rute' => 'sdm.presensi.index', 'aktif' => ['sdm.presensi.*']];
            $sdm[] = ['label' => 'Cuti Saya', 'rute' => 'sdm.cuti.index', 'aktif' => ['sdm.cuti.*']];
            $sdm[] = ['label' => 'Honor Saya', 'rute' => 'sdm.honor.index', 'aktif' => ['sdm.honor.*']];
        }

        if ($sdm !== []) {
            $modul[] = self::modul('sdm', 'SDM', $sdm);
        }

        $pmb = [];

        if ($pengguna->isAdminPmb()) {
            $pmb[] = ['label' => 'Gelombang PMB', 'rute' => 'pmb.gelombang.index', 'aktif' => ['pmb.gelombang.*']];
            $pmb[] = ['label' => 'Jalur Masuk', 'rute' => 'pmb.jalur.index', 'aktif' => ['pmb.jalur.*']];
            $pmb[] = ['label' => 'Data Pendaftar', 'rute' => 'pmb.pendaftaran.index', 'aktif' => ['pmb.pendaftaran.*']];
            $pmb[] = ['label' => 'Seleksi', 'rute' => 'pmb.seleksi.index', 'aktif' => ['pmb.seleksi.*']];
            $pmb[] = ['label' => 'Pengaturan PMB', 'rute' => 'pmb.pengaturan.edit', 'aktif' => ['pmb.pengaturan.*']];
        }

        if ($pmb !== []) {
            $modul[] = self::modul('pmb', 'PMB', $pmb);
        }

        $penunjang = [];

        if ($pengguna->hasRole('super_admin')) {
            $penunjang[] = ['label' => 'Data Buku', 'rute' => 'perpustakaan.buku.index', 'aktif' => ['perpustakaan.buku.*', 'perpustakaan.eksemplar.*', 'perpustakaan.pengaturan.*']];
            $penunjang[] = ['label' => 'Kategori Buku', 'rute' => 'perpustakaan.kategori.index', 'aktif' => ['perpustakaan.kategori.*']];
            $penunjang[] = ['label' => 'Anggota Perpustakaan', 'rute' => 'perpustakaan.anggota.index', 'aktif' => ['perpustakaan.anggota.*']];
            $penunjang[] = ['label' => 'Sirkulasi & Peminjaman', 'rute' => 'perpustakaan.peminjaman.index', 'aktif' => ['perpustakaan.peminjaman.*']];
            $penunjang[] = ['label' => 'Reservasi Buku', 'rute' => 'perpustakaan.reservasi.index', 'aktif' => ['perpustakaan.reservasi.*']];
            $penunjang[] = ['label' => 'Denda & Blokir', 'rute' => 'perpustakaan.denda.index', 'aktif' => ['perpustakaan.denda.*']];
            $penunjang[] = ['label' => 'Notifikasi Perpustakaan', 'rute' => 'perpustakaan.notifikasi.index', 'aktif' => ['perpustakaan.notifikasi.*']];
            $penunjang[] = ['label' => 'Label QR Eksemplar', 'rute' => 'perpustakaan.label.index', 'aktif' => ['perpustakaan.label.*']];
            $penunjang[] = ['label' => 'Laporan Perpustakaan', 'rute' => 'perpustakaan.laporan.index', 'aktif' => ['perpustakaan.laporan.*']];
            $penunjang[] = ['label' => 'Katalog Buku', 'rute' => 'perpustakaan.katalog.index', 'aktif' => ['perpustakaan.katalog.*']];
            $penunjang[] = ['label' => 'Inventaris Aset', 'rute' => 'inventaris.aset.index', 'aktif' => ['inventaris.aset.*', 'inventaris.mutasi.*']];
            $penunjang[] = ['label' => 'Laporan Nilai Aset', 'rute' => 'inventaris.laporan.index', 'aktif' => ['inventaris.laporan.*']];
            $penunjang[] = ['label' => 'Surat Menyurat', 'rute' => 'surat.index', 'aktif' => ['surat.index', 'surat.create', 'surat.store', 'surat.show', 'surat.edit', 'surat.update', 'surat.destroy', 'surat.pengajuan.*', 'surat.cetak', 'surat.pdf']];
            $penunjang[] = ['label' => 'Pengajuan Surat', 'rute' => 'surat.pengajuan.index', 'aktif' => ['surat.pengajuan.*']];
            $penunjang[] = ['label' => 'Template Surat', 'rute' => 'surat.template.form', 'aktif' => ['surat.template.*']];
            $penunjang[] = ['label' => 'Kelola Pengumuman', 'rute' => 'pengumuman.kelola.index', 'aktif' => ['pengumuman.kelola.*']];
            $penunjang[] = ['label' => 'Pengumuman', 'rute' => 'pengumuman.index', 'aktif' => ['pengumuman.index', 'pengumuman.show']];
        } elseif ($pengguna->hasRole('pustakawan') || $pengguna->hasRole('admin_akademik')) {
            $penunjang[] = ['label' => 'Data Buku', 'rute' => 'perpustakaan.buku.index', 'aktif' => ['perpustakaan.buku.*', 'perpustakaan.eksemplar.*', 'perpustakaan.pengaturan.*']];
            $penunjang[] = ['label' => 'Kategori Buku', 'rute' => 'perpustakaan.kategori.index', 'aktif' => ['perpustakaan.kategori.*']];
            $penunjang[] = ['label' => 'Anggota Perpustakaan', 'rute' => 'perpustakaan.anggota.index', 'aktif' => ['perpustakaan.anggota.*']];
            $penunjang[] = ['label' => 'Sirkulasi & Peminjaman', 'rute' => 'perpustakaan.peminjaman.index', 'aktif' => ['perpustakaan.peminjaman.*']];
            $penunjang[] = ['label' => 'Reservasi Buku', 'rute' => 'perpustakaan.reservasi.index', 'aktif' => ['perpustakaan.reservasi.*']];
            $penunjang[] = ['label' => 'Denda & Blokir', 'rute' => 'perpustakaan.denda.index', 'aktif' => ['perpustakaan.denda.*']];
            $penunjang[] = ['label' => 'Notifikasi Perpustakaan', 'rute' => 'perpustakaan.notifikasi.index', 'aktif' => ['perpustakaan.notifikasi.*']];
            $penunjang[] = ['label' => 'Label QR Eksemplar', 'rute' => 'perpustakaan.label.index', 'aktif' => ['perpustakaan.label.*']];
            $penunjang[] = ['label' => 'Laporan Perpustakaan', 'rute' => 'perpustakaan.laporan.index', 'aktif' => ['perpustakaan.laporan.*']];
            $penunjang[] = ['label' => 'Katalog Buku', 'rute' => 'perpustakaan.katalog.index', 'aktif' => ['perpustakaan.katalog.*']];
            $penunjang[] = ['label' => 'Pengumuman', 'rute' => 'pengumuman.index', 'aktif' => ['pengumuman.index', 'pengumuman.show']];
        } elseif ($pengguna->hasRole('admin_umum')) {
            $penunjang[] = ['label' => 'Inventaris Aset', 'rute' => 'inventaris.aset.index', 'aktif' => ['inventaris.aset.*', 'inventaris.mutasi.*']];
            $penunjang[] = ['label' => 'Laporan Nilai Aset', 'rute' => 'inventaris.laporan.index', 'aktif' => ['inventaris.laporan.*']];
            $penunjang[] = ['label' => 'Surat Menyurat', 'rute' => 'surat.index', 'aktif' => ['surat.index', 'surat.create', 'surat.store', 'surat.show', 'surat.edit', 'surat.update', 'surat.destroy', 'surat.pengajuan.*', 'surat.cetak', 'surat.pdf']];
            $penunjang[] = ['label' => 'Pengajuan Surat', 'rute' => 'surat.pengajuan.index', 'aktif' => ['surat.pengajuan.*']];
            $penunjang[] = ['label' => 'Template Surat', 'rute' => 'surat.template.form', 'aktif' => ['surat.template.*']];
            $penunjang[] = ['label' => 'Kelola Pengumuman', 'rute' => 'pengumuman.kelola.index', 'aktif' => ['pengumuman.kelola.*']];
            $penunjang[] = ['label' => 'Pengumuman', 'rute' => 'pengumuman.index', 'aktif' => ['pengumuman.index', 'pengumuman.show']];
        } else {
            $penunjang[] = ['label' => 'Katalog Buku', 'rute' => 'perpustakaan.katalog.index', 'aktif' => ['perpustakaan.katalog.*']];

            if ($pengguna->isMahasiswa() || $pengguna->isDosen()) {
                $penunjang[] = ['label' => 'Pinjaman Saya', 'rute' => 'perpustakaan.pinjaman-saya.index', 'aktif' => ['perpustakaan.pinjaman-saya.*']];
                $penunjang[] = ['label' => 'Notifikasi Perpustakaan', 'rute' => 'perpustakaan.notifikasi.index', 'aktif' => ['perpustakaan.notifikasi.*']];
            }

            if ($pengguna->isMahasiswa()) {
                $penunjang[] = ['label' => 'Surat Keterangan', 'rute' => 'surat-saya.index', 'aktif' => ['surat-saya.*']];
            }

            $penunjang[] = ['label' => 'Pengumuman', 'rute' => 'pengumuman.index', 'aktif' => ['pengumuman.index', 'pengumuman.show']];
        }

        if ($penunjang !== []) {
            $modul[] = self::modul('penunjang', 'Penunjang', $penunjang);
        }

        $spmi = [];

        if ($pengguna->isStafMutu()) {
            $spmi = [
                ['label' => 'Dasbor SPMI', 'rute' => 'spmi.index', 'aktif' => ['spmi.index']],
                ['label' => 'Standar Mutu', 'rute' => 'spmi.standar.index', 'aktif' => ['spmi.standar.*']],
                ['label' => 'Dokumen Mutu', 'rute' => 'spmi.dokumen.index', 'aktif' => ['spmi.dokumen.*']],
                ['label' => 'Siklus PPEPP', 'rute' => 'spmi.siklus.index', 'aktif' => ['spmi.siklus.*']],
                ['label' => 'AMI', 'rute' => 'ami.index', 'aktif' => ['ami.index']],
                ['label' => 'Periode & Lingkup AMI', 'rute' => 'ami.periode.index', 'aktif' => ['ami.periode.*']],
                ['label' => 'Auditor', 'rute' => 'ami.auditor.index', 'aktif' => ['ami.auditor.*']],
                ['label' => 'Jadwal Audit', 'rute' => 'ami.tugas.index', 'aktif' => ['ami.tugas.*']],
                ['label' => 'Instrumen AMI', 'rute' => 'ami.instrumen.index', 'aktif' => ['ami.instrumen.*']],
                ['label' => 'Temuan Audit', 'rute' => 'ami.temuan.index', 'aktif' => ['ami.temuan.*']],
                ['label' => 'Laporan AMI', 'rute' => 'ami.laporan.index', 'aktif' => ['ami.laporan.*']],
                ['label' => 'RTM', 'rute' => 'rtm.index', 'aktif' => ['rtm.*']],
                ['label' => 'Akreditasi', 'rute' => 'akreditasi.index', 'aktif' => ['akreditasi.*']],
                ['label' => 'Laporan Mutu', 'rute' => 'spmi.laporan.index', 'aktif' => ['spmi.laporan.*']],
                ['label' => 'Master Data Mutu', 'rute' => 'spmi.master.index', 'aktif' => ['spmi.master.*']],
                ['label' => 'Templat Mutu', 'rute' => 'spmi.templat.index', 'aktif' => ['spmi.templat.*']],
                ['label' => 'Checklist AMI', 'rute' => 'ami.checklist.index', 'aktif' => ['ami.checklist.*']],
                ['label' => 'Impor & Ekspor Mutu', 'rute' => 'spmi.impor.index', 'aktif' => ['spmi.impor.*', 'spmi.ekspor.*']],
            ];
        } elseif ($pengguna->isDosen() || $pengguna->isMahasiswa()) {
            $spmi = [
                ['label' => 'Informasi Mutu', 'rute' => 'mutu.informasi', 'aktif' => ['mutu.informasi']],
            ];
        }

        if ($spmi !== []) {
            $modul[] = self::modul('spmi', 'SPMI & AMI', $spmi);
        }

        $pddikti = [];

        if ($pengguna->hasRole('super_admin')) {
            $pddikti[] = ['label' => 'Sinkron PDDIKTI', 'rute' => 'feeder.index', 'aktif' => ['feeder.*']];
        }

        if ($pengguna->isAdminPmb()) {
            $pddikti[] = ['label' => 'Laporan PDDikti', 'rute' => 'pmb.laporan.index', 'aktif' => ['pmb.laporan.*']];
        }

        if ($pddikti !== []) {
            $modul[] = self::modul('pddikti', 'PDDIKTI', $pddikti);
        }

        if ($pengguna->hasRole('super_admin')) {
            $modul[] = self::modul('website', 'Website', [
                ['label' => 'Konten Website', 'rute' => 'konten-website.edit', 'aktif' => ['konten-website.*', 'cms.pengaturan.*', 'cms.statistik.*', 'cms.prodi.*', 'cms.fasilitas.*', 'cms.artikel.*']],
                ['label' => 'Landing Page', 'rute' => 'beranda', 'aktif' => ['beranda'], 'baru_tab' => true],
            ]);
        }

        $akun = [
            ['label' => 'Ubah Kata Sandi', 'rute' => 'password.edit', 'aktif' => ['password.*']],
        ];

        if ($pengguna->isAdminAkademik()) {
            $akun[] = ['label' => 'Audit Log', 'rute' => 'audit-log.index', 'aktif' => ['audit-log.*']];
        }

        if ($pengguna->hasRole('super_admin')) {
            $akun[] = ['label' => 'Pengaturan Sistem', 'rute' => 'pengaturan-sistem.edit', 'aktif' => ['pengaturan-sistem.*']];
            $akun[] = ['label' => 'Backup Database', 'rute' => 'backup.index', 'aktif' => ['backup.*']];
        }

        $modul[] = self::modul('akun', 'Akun', $akun);

        return $modul;
    }

    /**
     * Modul yang memuat halaman aktif saat ini.
     *
     * @param  array<int, array<string, mixed>>  $modul
     * @return array<string, mixed>|null
     */
    public static function aktif(array $modul): ?array
    {
        foreach ($modul as $grup) {
            foreach ($grup['items'] as $item) {
                if (request()->routeIs($item['aktif'])) {
                    return $grup;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $tambahan
     * @return array<string, mixed>
     */
    private static function modul(string $kunci, string $label, array $items, array $tambahan = []): array
    {
        return array_merge([
            'kunci' => $kunci,
            'label' => $label,
            'ikon' => self::IKON[$kunci] ?? [],
            'segera' => false,
            'langsung' => false,
            'items' => array_map(fn (array $item) => array_merge(['baru_tab' => false], $item), $items),
        ], $tambahan);
    }
}
