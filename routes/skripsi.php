<?php

use App\Http\Controllers\KemiripanController;
use App\Http\Controllers\LaporanAkademikController;
use App\Http\Controllers\SkripsiController;
use App\Http\Controllers\WisudaController;
use App\Http\Controllers\YudisiumController;
use Illuminate\Support\Facades\Route;

Route::get('verifikasi-skripsi/{token}', [SkripsiController::class, 'verifikasi'])->name('skripsi.verifikasi');
Route::get('verifikasi-yudisium/{token}', [YudisiumController::class, 'verifikasi'])->name('yudisium.verifikasi');

Route::middleware('auth')->prefix('skripsi')->name('skripsi.')->group(function () {
    Route::get('/', [SkripsiController::class, 'index'])->name('index');

    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('ajukan', [SkripsiController::class, 'create'])->name('create');
        Route::post('/', [SkripsiController::class, 'store'])->name('store');
        Route::post('{skripsi}/bimbingan', [SkripsiController::class, 'tambahBimbingan'])
            ->whereNumber('skripsi')->name('bimbingan.store');
        Route::post('{skripsi}/revisi-final', [SkripsiController::class, 'unggahRevisiFinal'])
            ->whereNumber('skripsi')->name('revisi-final');
    });

    Route::middleware('role:super_admin|admin_akademik|operator_prodi|dosen')->group(function () {
        Route::get('bimbingan', [SkripsiController::class, 'bimbingan'])->name('bimbingan.index');
        Route::post('bimbingan/{bimbingan}/tinjau', [SkripsiController::class, 'tinjauBimbingan'])
            ->whereNumber('bimbingan')->name('bimbingan.tinjau');
        Route::post('{skripsi}/nilai', [SkripsiController::class, 'inputNilai'])
            ->whereNumber('skripsi')->name('nilai');
        Route::post('{skripsi}/cek-kemiripan', [KemiripanController::class, 'cekSkripsi'])
            ->whereNumber('skripsi')->name('cek-kemiripan');
    });

    Route::middleware('role:super_admin|admin_akademik|operator_prodi')->group(function () {
        Route::post('{skripsi}/setujui-judul', [SkripsiController::class, 'setujuiJudul'])
            ->whereNumber('skripsi')->name('setujui-judul');
        Route::post('{skripsi}/tolak-judul', [SkripsiController::class, 'tolakJudul'])
            ->whereNumber('skripsi')->name('tolak-judul');
        Route::post('{skripsi}/jadwal-sidang', [SkripsiController::class, 'jadwalSidang'])
            ->whereNumber('skripsi')->name('jadwal-sidang');
        Route::post('{skripsi}/persyaratan', [SkripsiController::class, 'tambahPersyaratan'])
            ->whereNumber('skripsi')->name('persyaratan.store');
        Route::post('persyaratan/{persyaratan}/centang', [SkripsiController::class, 'centangPersyaratan'])
            ->whereNumber('persyaratan')->name('persyaratan.centang');
    });

    Route::get('{skripsi}', [SkripsiController::class, 'show'])->whereNumber('skripsi')->name('show');
    Route::get('{skripsi}/berita-acara/cetak', [SkripsiController::class, 'beritaAcaraCetak'])
        ->whereNumber('skripsi')->name('berita-acara.cetak');
    Route::get('{skripsi}/berita-acara/pdf', [SkripsiController::class, 'beritaAcaraPdf'])
        ->whereNumber('skripsi')->name('berita-acara.pdf');
});

Route::middleware('auth')->prefix('yudisium')->name('yudisium.')->group(function () {
    Route::middleware('role:super_admin|admin_akademik|operator_prodi|mahasiswa')->group(function () {
        Route::get('/', [YudisiumController::class, 'index'])->name('index');
    });

    Route::middleware('role:mahasiswa')->group(function () {
        Route::post('/', [YudisiumController::class, 'store'])->name('store');
    });

    Route::middleware('role:super_admin|admin_akademik')->group(function () {
        Route::post('validasi-massal', [YudisiumController::class, 'validasiMassal'])->name('validasi-massal');
        Route::post('{yudisium}/putuskan', [YudisiumController::class, 'putuskan'])
            ->whereNumber('yudisium')->name('putuskan');
    });

    Route::middleware('role:super_admin|admin_akademik|operator_prodi|mahasiswa')->group(function () {
        Route::get('{yudisium}', [YudisiumController::class, 'show'])->whereNumber('yudisium')->name('show');
        Route::get('{yudisium}/surat-keterangan/cetak', [YudisiumController::class, 'cetakSurat'])
            ->whereNumber('yudisium')->name('surat-keterangan.cetak');
        Route::get('{yudisium}/surat-keterangan/pdf', [YudisiumController::class, 'pdfSurat'])
            ->whereNumber('yudisium')->name('surat-keterangan.pdf');
        Route::get('{yudisium}/berita-acara/cetak', [YudisiumController::class, 'cetakBeritaAcara'])
            ->whereNumber('yudisium')->name('berita-acara.cetak');
        Route::get('{yudisium}/berita-acara/pdf', [YudisiumController::class, 'pdfBeritaAcara'])
            ->whereNumber('yudisium')->name('berita-acara.pdf');
        Route::get('{yudisium}/transkrip/cetak', [YudisiumController::class, 'cetakTranskrip'])
            ->whereNumber('yudisium')->name('transkrip.cetak');
        Route::get('{yudisium}/transkrip/pdf', [YudisiumController::class, 'pdfTranskrip'])
            ->whereNumber('yudisium')->name('transkrip.pdf');
    });
});

Route::middleware('auth')->prefix('wisuda')->name('wisuda.')->group(function () {
    Route::middleware('role:super_admin|admin_akademik|mahasiswa')->group(function () {
        Route::get('/', [WisudaController::class, 'index'])->name('index');
    });

    Route::middleware('role:super_admin|admin_akademik')->group(function () {
        Route::get('create', [WisudaController::class, 'create'])->name('create');
        Route::post('/', [WisudaController::class, 'store'])->name('store');
    });

    Route::middleware('role:mahasiswa')->group(function () {
        Route::post('{wisuda}/daftar', [WisudaController::class, 'daftar'])->whereNumber('wisuda')->name('daftar');
        Route::post('peserta/{peserta}/batalkan', [WisudaController::class, 'batalkanPeserta'])
            ->whereNumber('peserta')->name('peserta.batalkan');
    });

    Route::middleware('role:super_admin|admin_akademik')->group(function () {
        Route::post('peserta/{peserta}', [WisudaController::class, 'perbaruiPeserta'])
            ->whereNumber('peserta')->name('peserta.update');
        Route::get('{wisuda}/edit', [WisudaController::class, 'edit'])->whereNumber('wisuda')->name('edit');
        Route::put('{wisuda}', [WisudaController::class, 'update'])->whereNumber('wisuda')->name('update');
        Route::delete('{wisuda}', [WisudaController::class, 'destroy'])->whereNumber('wisuda')->name('destroy');
    });

    Route::middleware('role:super_admin|admin_akademik|mahasiswa')->group(function () {
        Route::get('{wisuda}', [WisudaController::class, 'show'])->whereNumber('wisuda')->name('show');
    });
});

Route::middleware(['auth', 'role:super_admin|admin_akademik|operator_prodi'])
    ->prefix('laporan-akademik')
    ->name('laporan-akademik.')
    ->group(function () {
        Route::get('/', [LaporanAkademikController::class, 'index'])->name('index');

        foreach (['skripsi' => 'skripsi', 'sidang' => 'sidang', 'yudisium' => 'yudisium', 'wisuda' => 'wisuda'] as $kunci => $metode) {
            Route::get($kunci.'/cetak', [LaporanAkademikController::class, $metode.'Cetak'])->name($kunci.'.cetak');
            Route::get($kunci.'/pdf', [LaporanAkademikController::class, $metode.'Pdf'])->name($kunci.'.pdf');
            Route::get($kunci.'/xlsx', [LaporanAkademikController::class, $metode.'Xlsx'])->name($kunci.'.xlsx');
        }
    });
