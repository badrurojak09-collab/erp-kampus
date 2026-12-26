<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\BatasNilaiController;
use App\Http\Controllers\BkdController;
use App\Http\Controllers\BkdKegiatanController;
use App\Http\Controllers\CutiAkademikController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KhsController;
use App\Http\Controllers\KrsController;
use App\Http\Controllers\KurikulumController;
use App\Http\Controllers\LaporanPengajarController;
use App\Http\Controllers\LkdKegiatanController;
use App\Http\Controllers\MahasiswaPindahanController;
use App\Http\Controllers\NilaiKelasController;
use App\Http\Controllers\PemantauanKrsController;
use App\Http\Controllers\PersetujuanKrsController;
use App\Http\Controllers\PerwalianController;
use App\Http\Controllers\PindahanKonversiController;
use App\Http\Controllers\PindahanLaporanController;
use App\Http\Controllers\RekapPresensiController;
use App\Http\Controllers\RevisiNilaiController;
use App\Http\Controllers\RiwayatStatusController;
use App\Http\Controllers\TranskripController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('siakad')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Kurikulum
    |--------------------------------------------------------------------------
    */
    Route::get('kurikulum', [KurikulumController::class, 'index'])
        ->middleware('role:super_admin|admin_akademik|operator_prodi')
        ->name('kurikulum.index');

    Route::middleware('role:super_admin|admin_akademik')->group(function () {
        Route::get('kurikulum/create', [KurikulumController::class, 'create'])->name('kurikulum.create');
        Route::post('kurikulum', [KurikulumController::class, 'store'])->name('kurikulum.store');
        Route::get('kurikulum/{kurikulum}/edit', [KurikulumController::class, 'edit'])->name('kurikulum.edit');
        Route::put('kurikulum/{kurikulum}', [KurikulumController::class, 'update'])->name('kurikulum.update');
        Route::delete('kurikulum/{kurikulum}', [KurikulumController::class, 'destroy'])->name('kurikulum.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Kelas kuliah, absensi, dan nilai
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_akademik|operator_prodi|dosen')->group(function () {
        Route::get('kelas', [KelasController::class, 'index'])->name('kelas.index');
        Route::get('kelas/{kelas}', [KelasController::class, 'show'])->whereNumber('kelas')->name('kelas.show');
        Route::get('kelas/{kelas}/absensi/{pertemuan}', [AbsensiController::class, 'edit'])
            ->whereNumber('pertemuan')->name('absensi.edit');
        Route::put('kelas/{kelas}/absensi/{pertemuan}', [AbsensiController::class, 'update'])
            ->whereNumber('pertemuan')->name('absensi.update');
        Route::get('kelas/{kelas}/nilai', [NilaiKelasController::class, 'edit'])->name('nilai.edit');
        Route::put('kelas/{kelas}/nilai', [NilaiKelasController::class, 'update'])->name('nilai.update');
        Route::put('kelas/{kelas}/komponen-nilai', [NilaiKelasController::class, 'updateKomponen'])
            ->name('nilai.komponen');
        Route::post('kelas/{kelas}/nilai/ajukan', [NilaiKelasController::class, 'ajukan'])
            ->name('nilai.ajukan');
        Route::post('kelas/{kelas}/nilai/revisi', [NilaiKelasController::class, 'ajukanRevisi'])
            ->name('nilai.revisi');
        Route::get('kelas/{kelas}/rekap-presensi', [RekapPresensiController::class, 'kelas'])
            ->name('rekap-presensi.kelas');
        Route::get('kelas/{kelas}/rekap-presensi/csv', [RekapPresensiController::class, 'eksporCsv'])
            ->name('rekap-presensi.csv');
        Route::get('kelas/{kelas}/rekap-presensi/xlsx', [RekapPresensiController::class, 'eksporXlsx'])
            ->name('rekap-presensi.xlsx');
    });

    Route::middleware('role:super_admin|admin_akademik|operator_prodi')->group(function () {
        Route::post('kelas/{kelas}/nilai/sahkan', [NilaiKelasController::class, 'sahkan'])
            ->name('nilai.sahkan');

        Route::get('revisi-nilai', [RevisiNilaiController::class, 'index'])->name('revisi-nilai.index');
        Route::post('revisi-nilai/{revisiNilai}/setujui', [RevisiNilaiController::class, 'setujui'])
            ->name('revisi-nilai.setujui');
        Route::post('revisi-nilai/{revisiNilai}/tolak', [RevisiNilaiController::class, 'tolak'])
            ->name('revisi-nilai.tolak');

        Route::get('riwayat-status', [RiwayatStatusController::class, 'index'])->name('riwayat-status.index');
    });

    Route::middleware('role:super_admin|admin_akademik|operator_prodi')->group(function () {
        Route::get('kelas/create', [KelasController::class, 'create'])->name('kelas.create');
        Route::post('kelas', [KelasController::class, 'store'])->name('kelas.store');
        Route::get('kelas/{kelas}/edit', [KelasController::class, 'edit'])->name('kelas.edit');
        Route::put('kelas/{kelas}', [KelasController::class, 'update'])->name('kelas.update');
        Route::delete('kelas/{kelas}', [KelasController::class, 'destroy'])->name('kelas.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | KRS mahasiswa
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('krs', [KrsController::class, 'index'])->name('krs.index');
        Route::post('krs/kelas', [KrsController::class, 'tambahKelas'])->name('krs.tambah');
        Route::delete('krs/kelas/{krsItem}', [KrsController::class, 'hapusKelas'])->name('krs.hapus');
        Route::post('krs/ajukan', [KrsController::class, 'ajukan'])->name('krs.ajukan');
    });

    /*
    |--------------------------------------------------------------------------
    | Persetujuan KRS oleh dosen wali
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_akademik|operator_prodi|dosen')->group(function () {
        Route::get('persetujuan-krs', [PersetujuanKrsController::class, 'index'])->name('persetujuan-krs.index');
        Route::get('persetujuan-krs/{krs}', [PemantauanKrsController::class, 'show'])->name('persetujuan-krs.show');
        Route::post('persetujuan-krs/{krs}/setujui', [PersetujuanKrsController::class, 'setujui'])
            ->name('persetujuan-krs.setujui');
        Route::post('persetujuan-krs/{krs}/tolak', [PersetujuanKrsController::class, 'tolak'])
            ->name('persetujuan-krs.tolak');
    });

    /*
    |--------------------------------------------------------------------------
    | Pemantauan KRS (admin dan operator prodi)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_akademik|operator_prodi')->group(function () {
        Route::get('pemantauan-krs', [PemantauanKrsController::class, 'index'])->name('pemantauan-krs.index');
        Route::get('pemantauan-krs/{krs}', [PemantauanKrsController::class, 'show'])->name('pemantauan-krs.show');
    });

    Route::middleware('role:super_admin|admin_akademik')->group(function () {
        Route::post('pemantauan-krs/{krs}/override-krs', [PemantauanKrsController::class, 'overrideKrs'])
            ->name('pemantauan-krs.override-krs');
    });

    /*
    |--------------------------------------------------------------------------
    | Cuti akademik
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_akademik|operator_prodi|mahasiswa')->group(function () {
        Route::get('cuti-akademik', [CutiAkademikController::class, 'index'])->name('cuti-akademik.index');
        Route::get('cuti-akademik/{cutiAkademik}', [CutiAkademikController::class, 'show'])
            ->whereNumber('cutiAkademik')->name('cuti-akademik.show');
        Route::post('cuti-akademik/{cutiAkademik}/batalkan', [CutiAkademikController::class, 'batalkan'])
            ->whereNumber('cutiAkademik')->name('cuti-akademik.batalkan');
    });

    Route::middleware('role:super_admin|admin_akademik|mahasiswa')->group(function () {
        Route::get('cuti-akademik/create', [CutiAkademikController::class, 'create'])
            ->name('cuti-akademik.create');
        Route::post('cuti-akademik', [CutiAkademikController::class, 'store'])
            ->name('cuti-akademik.store');
    });

    Route::middleware('role:super_admin|admin_akademik')->group(function () {
        Route::post('cuti-akademik/{cutiAkademik}/setujui', [CutiAkademikController::class, 'setujui'])
            ->whereNumber('cutiAkademik')->name('cuti-akademik.setujui');
        Route::post('cuti-akademik/{cutiAkademik}/tolak', [CutiAkademikController::class, 'tolak'])
            ->whereNumber('cutiAkademik')->name('cuti-akademik.tolak');
        Route::post('cuti-akademik/{cutiAkademik}/aktif-kembali', [CutiAkademikController::class, 'aktifKembali'])
            ->whereNumber('cutiAkademik')->name('cuti-akademik.aktif-kembali');
    });

    /*
    |--------------------------------------------------------------------------
    | Mahasiswa pindahan
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_akademik|operator_prodi')->group(function () {
        Route::get('pindahan', [MahasiswaPindahanController::class, 'index'])->name('pindahan.index');
        Route::get('pindahan/laporan', [PindahanLaporanController::class, 'index'])->name('pindahan.laporan');
        Route::get('pindahan/laporan/ekspor/xlsx', [PindahanLaporanController::class, 'eksporXlsx'])->name('pindahan.laporan.ekspor.xlsx');
        Route::get('pindahan/laporan/ekspor/csv', [PindahanLaporanController::class, 'eksporCsv'])->name('pindahan.laporan.ekspor.csv');
        Route::get('pindahan/laporan/pdf', [PindahanLaporanController::class, 'pdf'])->name('pindahan.laporan.pdf');
        Route::get('pindahan/laporan/xlsx', [PindahanLaporanController::class, 'eksporXlsx'])->name('pindahan.laporan.xlsx');
        Route::get('pindahan/laporan/csv', [PindahanLaporanController::class, 'eksporCsv'])->name('pindahan.laporan.csv');
        Route::get('pindahan/create', [MahasiswaPindahanController::class, 'create'])->name('pindahan.create');
        Route::post('pindahan', [MahasiswaPindahanController::class, 'store'])->name('pindahan.store');
        Route::get('pindahan/{pindahan}', [MahasiswaPindahanController::class, 'show'])
            ->whereNumber('pindahan')->name('pindahan.show');
        Route::get('pindahan/{pindahan}/edit', [MahasiswaPindahanController::class, 'edit'])
            ->whereNumber('pindahan')->name('pindahan.edit');
        Route::put('pindahan/{pindahan}', [MahasiswaPindahanController::class, 'update'])
            ->whereNumber('pindahan')->name('pindahan.update');
        Route::delete('pindahan/{pindahan}', [MahasiswaPindahanController::class, 'destroy'])
            ->whereNumber('pindahan')->name('pindahan.destroy');
        Route::post('pindahan/{pindahan}/ajukan', [MahasiswaPindahanController::class, 'ajukan'])
            ->whereNumber('pindahan')->name('pindahan.ajukan');
        Route::post('pindahan/{pindahan}/verifikasi', [MahasiswaPindahanController::class, 'verifikasi'])
            ->whereNumber('pindahan')->name('pindahan.verifikasi');
        Route::post('pindahan/{pindahan}/setujui', [MahasiswaPindahanController::class, 'setujui'])
            ->whereNumber('pindahan')->name('pindahan.setujui');
        Route::post('pindahan/{pindahan}/tolak', [MahasiswaPindahanController::class, 'tolak'])
            ->whereNumber('pindahan')->name('pindahan.tolak');
        Route::get('pindahan/{pindahan}/berkas/{jenis}', [MahasiswaPindahanController::class, 'berkas'])
            ->whereNumber('pindahan')
            ->where('jenis', 'transkrip|surat_pindah|akreditasi')
            ->name('pindahan.berkas');
        Route::get('pindahan/{pindahan}/bukti-pdf', [MahasiswaPindahanController::class, 'buktiPdf'])
            ->whereNumber('pindahan')->name('pindahan.bukti-pdf');
        Route::get('pindahan/{pindahan}/sk-pdf', [MahasiswaPindahanController::class, 'skPdf'])
            ->whereNumber('pindahan')->name('pindahan.sk-pdf');
        Route::get('pindahan/{pindahan}/bukti/cetak', [MahasiswaPindahanController::class, 'buktiPdf'])
            ->whereNumber('pindahan')->name('pindahan.bukti.cetak');
        Route::get('pindahan/{pindahan}/bukti/pdf', [MahasiswaPindahanController::class, 'buktiPdf'])
            ->whereNumber('pindahan')->name('pindahan.bukti.pdf');
        Route::get('pindahan/{pindahan}/sk/cetak', [MahasiswaPindahanController::class, 'skPdf'])
            ->whereNumber('pindahan')->name('pindahan.sk.cetak');
        Route::get('pindahan/{pindahan}/sk/pdf', [MahasiswaPindahanController::class, 'skPdf'])
            ->whereNumber('pindahan')->name('pindahan.sk.pdf');
        Route::get('pindahan/{pindahan}/cetak-bukti', [MahasiswaPindahanController::class, 'buktiPdf'])
            ->whereNumber('pindahan')->name('pindahan.cetak-bukti');
        Route::get('pindahan/{pindahan}/cetak-sk', [MahasiswaPindahanController::class, 'skPdf'])
            ->whereNumber('pindahan')->name('pindahan.cetak-sk');

        Route::get('pindahan/{pindahan}/konversi', [PindahanKonversiController::class, 'index'])
            ->whereNumber('pindahan')->name('pindahan.konversi.index');
        Route::post('pindahan/{pindahan}/konversi', [PindahanKonversiController::class, 'store'])
            ->whereNumber('pindahan')->name('pindahan.konversi.store');
        Route::put('pindahan/{pindahan}/konversi/{konversi}', [PindahanKonversiController::class, 'update'])
            ->whereNumber('pindahan')->whereNumber('konversi')->name('pindahan.konversi.update');
        Route::delete('pindahan/{pindahan}/konversi/{konversi}', [PindahanKonversiController::class, 'destroy'])
            ->whereNumber('pindahan')->whereNumber('konversi')->name('pindahan.konversi.destroy');
        Route::post('pindahan/{pindahan}/konversi/{konversi}/setujui', [PindahanKonversiController::class, 'setujui'])
            ->whereNumber('pindahan')->whereNumber('konversi')->name('pindahan.konversi.setujui');
        Route::post('pindahan/{pindahan}/konversi/{konversi}/tolak', [PindahanKonversiController::class, 'tolak'])
            ->whereNumber('pindahan')->whereNumber('konversi')->name('pindahan.konversi.tolak');
        Route::get('pindahan/{pindahan}/konversi/pdf', [PindahanKonversiController::class, 'pdf'])
            ->whereNumber('pindahan')->name('pindahan.konversi.pdf');
        Route::get('pindahan/{pindahan}/konversi/cetak', [PindahanKonversiController::class, 'pdf'])
            ->whereNumber('pindahan')->name('pindahan.konversi.cetak');
        Route::get('pindahan/{pindahan}/konversi/ekspor/xlsx', [PindahanKonversiController::class, 'eksporXlsx'])
            ->whereNumber('pindahan')->name('pindahan.konversi.ekspor.xlsx');
        Route::get('pindahan/{pindahan}/konversi/ekspor/csv', [PindahanKonversiController::class, 'eksporCsv'])
            ->whereNumber('pindahan')->name('pindahan.konversi.ekspor.csv');
        Route::get('pindahan/{pindahan}/konversi/xlsx', [PindahanKonversiController::class, 'eksporXlsx'])
            ->whereNumber('pindahan')->name('pindahan.konversi.xlsx');
        Route::get('pindahan/{pindahan}/konversi/csv', [PindahanKonversiController::class, 'eksporCsv'])
            ->whereNumber('pindahan')->name('pindahan.konversi.csv');
    });

    /*
    |--------------------------------------------------------------------------
    | KHS dan transkrip mahasiswa
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('khs', [KhsController::class, 'index'])->name('khs.index');
        Route::get('khs/cetak', [KhsController::class, 'cetak'])->name('khs.cetak');
        Route::get('khs/pdf', [KhsController::class, 'pdf'])->name('khs.pdf');
        Route::get('transkrip', [TranskripController::class, 'index'])->name('transkrip.index');
        Route::get('transkrip/cetak', [TranskripController::class, 'cetak'])->name('transkrip.cetak');
        Route::get('transkrip/pdf', [TranskripController::class, 'pdf'])->name('transkrip.pdf');
    });

    Route::middleware('role:super_admin|admin_akademik|operator_prodi')->group(function () {
        Route::get('mahasiswa/{mahasiswa}/khs', [KhsController::class, 'untukMahasiswa'])->name('khs.mahasiswa');
        Route::get('mahasiswa/{mahasiswa}/khs/cetak', [KhsController::class, 'cetakMahasiswa'])->name('khs.mahasiswa.cetak');
        Route::get('mahasiswa/{mahasiswa}/khs/pdf', [KhsController::class, 'pdfMahasiswa'])->name('khs.mahasiswa.pdf');
        Route::get('mahasiswa/{mahasiswa}/transkrip', [TranskripController::class, 'untukMahasiswa'])->name('transkrip.mahasiswa');
        Route::get('mahasiswa/{mahasiswa}/transkrip/cetak', [TranskripController::class, 'cetakMahasiswa'])->name('transkrip.mahasiswa.cetak');
        Route::get('mahasiswa/{mahasiswa}/transkrip/pdf', [TranskripController::class, 'pdfMahasiswa'])->name('transkrip.mahasiswa.pdf');
    });

    /*
    |--------------------------------------------------------------------------
    | Pengaturan batas nilai
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_akademik')->group(function () {
        Route::get('pengaturan-nilai', [BatasNilaiController::class, 'index'])->name('pengaturan-nilai.index');
        Route::put('pengaturan-nilai', [BatasNilaiController::class, 'update'])->name('pengaturan-nilai.update');
    });
});

/*
|--------------------------------------------------------------------------
| Laporan pengajaran dosen per semester
|--------------------------------------------------------------------------
*/
Route::middleware('auth')
    ->prefix('laporan-pengajar')
    ->name('laporan-pengajar.')
    ->group(function () {
        Route::get('/', [LaporanPengajarController::class, 'index'])
            ->middleware('role:super_admin|admin_akademik|admin_sdm|operator_prodi')
            ->name('index');

        Route::get('saya', [LaporanPengajarController::class, 'saya'])
            ->middleware('role:dosen')
            ->name('saya');

        Route::middleware('role:super_admin|admin_akademik|admin_sdm|operator_prodi|dosen')->group(function () {
            Route::get('ekspor/xlsx', [LaporanPengajarController::class, 'eksporXlsx'])->name('ekspor.xlsx');
            Route::get('ekspor/csv', [LaporanPengajarController::class, 'eksporCsv'])->name('ekspor.csv');
            Route::get('pdf', [LaporanPengajarController::class, 'pdf'])->name('pdf');
        });
    });

/*
|--------------------------------------------------------------------------
| Beban Kerja Dosen (BKD): kegiatan, lembar, dan rekap
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:super_admin|admin_akademik|admin_sdm|operator_prodi|dosen'])
    ->group(function () {
        Route::prefix('bkd')
            ->name('bkd.')
            ->group(function () {
                Route::get('lembar', [BkdController::class, 'lembar'])->name('lembar');
                Route::get('lembar/cetak', [BkdController::class, 'lembarCetak'])->name('lembar.cetak');
                Route::get('lembar/pdf', [BkdController::class, 'lembarPdf'])->name('lembar.pdf');
            });

        Route::prefix('bkd-kegiatan')
            ->name('bkd-kegiatan.')
            ->group(function () {
                Route::get('/', [BkdKegiatanController::class, 'index'])->name('index');
                Route::get('create', [BkdKegiatanController::class, 'create'])->name('create');
                Route::post('/', [BkdKegiatanController::class, 'store'])->name('store');
                Route::get('{kegiatan}/edit', [BkdKegiatanController::class, 'edit'])->name('edit');
                Route::put('{kegiatan}', [BkdKegiatanController::class, 'update'])->name('update');
                Route::delete('{kegiatan}', [BkdKegiatanController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('bkd/lkd')
            ->name('bkd.lkd.')
            ->group(function () {
                Route::get('/', [LkdKegiatanController::class, 'index'])->name('index');
                Route::get('create', [LkdKegiatanController::class, 'create'])->name('create');
                Route::post('/', [LkdKegiatanController::class, 'store'])->name('store');
                Route::get('verifikasi', [LkdKegiatanController::class, 'verifikasiIndex'])->name('verifikasi.index');
                Route::post('verifikasi/massal', [LkdKegiatanController::class, 'verifikasiMassal'])->name('verifikasi.massal');
                Route::post('verifikasi/{kegiatan}', [LkdKegiatanController::class, 'verifikasi'])->name('verifikasi');
                Route::post('{kegiatan}/buka-verifikasi', [LkdKegiatanController::class, 'bukaVerifikasi'])->name('buka-verifikasi');
                Route::get('{kegiatan}/edit', [LkdKegiatanController::class, 'edit'])->name('edit');
                Route::put('{kegiatan}', [LkdKegiatanController::class, 'update'])->name('update');
                Route::delete('{kegiatan}', [LkdKegiatanController::class, 'destroy'])->name('destroy');
            });
    });

Route::middleware('auth')->prefix('siakad')->group(function () {
    Route::middleware('role:super_admin|admin_akademik|operator_prodi|dosen')->group(function () {
        Route::get('perwalian', [PerwalianController::class, 'index'])->name('perwalian.index');
        Route::get('perwalian/ekspor/csv', [PerwalianController::class, 'eksporCsv'])->name('perwalian.ekspor.csv');
        Route::get('perwalian/ekspor/xlsx', [PerwalianController::class, 'eksporXlsx'])->name('perwalian.ekspor.xlsx');
        Route::get('perwalian/mahasiswa/{mahasiswa}', [PerwalianController::class, 'show'])->whereNumber('mahasiswa')->name('perwalian.show');
        Route::post('perwalian/mahasiswa/{mahasiswa}/catatan', [PerwalianController::class, 'store'])->whereNumber('mahasiswa')->name('perwalian.catatan.store');
        Route::put('perwalian/catatan/{catatan}', [PerwalianController::class, 'update'])->whereNumber('catatan')->name('perwalian.catatan.update');
        Route::post('perwalian/catatan/{catatan}/tutup', [PerwalianController::class, 'tutup'])->whereNumber('catatan')->name('perwalian.catatan.tutup');
        Route::get('perwalian/mahasiswa/{mahasiswa}/pdf', [PerwalianController::class, 'pdf'])->whereNumber('mahasiswa')->name('perwalian.pdf');
    });

    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('perwalian/saya', [PerwalianController::class, 'mahasiswaIndex'])->name('perwalian.mahasiswa.index');
        Route::post('perwalian/catatan/{catatan}/baca', [PerwalianController::class, 'baca'])->whereNumber('catatan')->name('perwalian.catatan.baca');
        Route::post('perwalian/catatan/{catatan}/tanggapi', [PerwalianController::class, 'tanggapi'])->whereNumber('catatan')->name('perwalian.catatan.tanggapi');
    });
});

Route::middleware(['auth', 'role:super_admin|admin_akademik|admin_sdm|operator_prodi'])
    ->group(function () {
        Route::prefix('bkd')
            ->name('bkd.')
            ->group(function () {
                Route::get('rekap', [BkdController::class, 'rekap'])->name('rekap');
                Route::get('rekap/xlsx', [BkdController::class, 'rekapXlsx'])->name('rekap.xlsx');
                Route::get('rekap/csv', [BkdController::class, 'rekapCsv'])->name('rekap.csv');
                Route::get('rekap/pdf', [BkdController::class, 'rekapPdf'])->name('rekap.pdf');
            });
    });
