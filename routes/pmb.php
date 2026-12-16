<?php

use App\Http\Controllers\AkreditasiInstitusiController;
use App\Http\Controllers\AkreditasiProdiController;
use App\Http\Controllers\AmiController;
use App\Http\Controllers\GelombangPmbController;
use App\Http\Controllers\JalurPmbController;
use App\Http\Controllers\LaporanPddiktiController;
use App\Http\Controllers\PendaftaranPmbController;
use App\Http\Controllers\PendaftaranPublikController;
use App\Http\Controllers\PengaturanPmbController;
use App\Http\Controllers\SeleksiPmbController;
use App\Http\Controllers\SpmiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PMB publik: pendaftaran dan cek status tanpa login
|--------------------------------------------------------------------------
*/
Route::prefix('pmb')->name('pmb.publik.')->group(function () {
    Route::get('/', [PendaftaranPublikController::class, 'create'])->name('create');
    Route::post('/', [PendaftaranPublikController::class, 'store'])->name('store');
    Route::get('status', [PendaftaranPublikController::class, 'status'])->name('status');
    Route::post('status/daftar-ulang', [PendaftaranPublikController::class, 'daftarUlang'])->name('daftar-ulang');
});

/*
|--------------------------------------------------------------------------
| Pengelolaan PMB: super admin dan admin PMB
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:super_admin|admin_pmb'])->prefix('pmb')->name('pmb.')->group(function () {
    Route::get('gelombang', [GelombangPmbController::class, 'index'])->name('gelombang.index');
    Route::get('gelombang/create', [GelombangPmbController::class, 'create'])->name('gelombang.create');
    Route::post('gelombang', [GelombangPmbController::class, 'store'])->name('gelombang.store');
    Route::get('gelombang/{gelombang}/edit', [GelombangPmbController::class, 'edit'])->name('gelombang.edit');
    Route::put('gelombang/{gelombang}', [GelombangPmbController::class, 'update'])->name('gelombang.update');
    Route::delete('gelombang/{gelombang}', [GelombangPmbController::class, 'destroy'])->name('gelombang.destroy');

    Route::get('jalur', [JalurPmbController::class, 'index'])->name('jalur.index');
    Route::get('jalur/create', [JalurPmbController::class, 'create'])->name('jalur.create');
    Route::post('jalur', [JalurPmbController::class, 'store'])->name('jalur.store');
    Route::get('jalur/{jalur}/edit', [JalurPmbController::class, 'edit'])->name('jalur.edit');
    Route::put('jalur/{jalur}', [JalurPmbController::class, 'update'])->name('jalur.update');
    Route::delete('jalur/{jalur}', [JalurPmbController::class, 'destroy'])->name('jalur.destroy');

    Route::get('pendaftar', [PendaftaranPmbController::class, 'index'])->name('pendaftaran.index');
    Route::get('pendaftar/{pendaftaran}', [PendaftaranPmbController::class, 'show'])->name('pendaftaran.show');
    Route::post('pendaftar/{pendaftaran}/verifikasi', [PendaftaranPmbController::class, 'verifikasi'])->name('pendaftaran.verifikasi');
    Route::post('pendaftar/{pendaftaran}/skor', [PendaftaranPmbController::class, 'skor'])->name('pendaftaran.skor');
    Route::post('pendaftar/{pendaftaran}/status', [PendaftaranPmbController::class, 'status'])->name('pendaftaran.status');
    Route::post('pendaftar/{pendaftaran}/daftar-ulang', [PendaftaranPmbController::class, 'daftarUlang'])->name('pendaftaran.daftar-ulang');

    Route::get('seleksi', [SeleksiPmbController::class, 'index'])->name('seleksi.index');
    Route::post('seleksi/hitung', [SeleksiPmbController::class, 'hitung'])->name('seleksi.hitung');
    Route::post('seleksi/tetapkan', [SeleksiPmbController::class, 'tetapkan'])->name('seleksi.tetapkan');

    Route::get('pengaturan', [PengaturanPmbController::class, 'edit'])->name('pengaturan.edit');
    Route::put('pengaturan', [PengaturanPmbController::class, 'update'])->name('pengaturan.update');

    Route::get('laporan-pddikti', [LaporanPddiktiController::class, 'index'])->name('laporan.index');
    Route::get('laporan-pddikti/mahasiswa.csv', [LaporanPddiktiController::class, 'mahasiswaCsv'])->name('laporan.mahasiswa-csv');
    Route::get('laporan-pddikti/dosen.csv', [LaporanPddiktiController::class, 'dosenCsv'])->name('laporan.dosen-csv');
    Route::get('laporan-pddikti/prodi.csv', [LaporanPddiktiController::class, 'prodiCsv'])->name('laporan.prodi-csv');
});

/*
|--------------------------------------------------------------------------
| Akreditasi: semua pengguna internal boleh melihat, hanya admin PMB mengubah
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('akreditasi', [AkreditasiProdiController::class, 'index'])->name('akreditasi.index');
    Route::get('spmi', [SpmiController::class, 'index'])->name('spmi.index');
    Route::post('spmi/unggah', [SpmiController::class, 'unggah'])->name('spmi.unggah');
    Route::post('spmi/sinkron-drive', [SpmiController::class, 'sinkronDrive'])->name('spmi.sinkron-drive');
    Route::get('ami', [AmiController::class, 'index'])->name('ami.index');

    Route::middleware('role:super_admin|admin_pmb')->group(function () {
        Route::get('akreditasi/prodi/create', [AkreditasiProdiController::class, 'create'])->name('akreditasi.prodi.create');
        Route::post('akreditasi/prodi', [AkreditasiProdiController::class, 'store'])->name('akreditasi.prodi.store');
        Route::get('akreditasi/prodi/{akreditasi}/edit', [AkreditasiProdiController::class, 'edit'])->name('akreditasi.prodi.edit');
        Route::put('akreditasi/prodi/{akreditasi}', [AkreditasiProdiController::class, 'update'])->name('akreditasi.prodi.update');
        Route::delete('akreditasi/prodi/{akreditasi}', [AkreditasiProdiController::class, 'destroy'])->name('akreditasi.prodi.destroy');

        Route::get('akreditasi/institusi', [AkreditasiInstitusiController::class, 'edit'])->name('akreditasi.institusi.edit');
        Route::put('akreditasi/institusi', [AkreditasiInstitusiController::class, 'update'])->name('akreditasi.institusi.update');
    });
});
