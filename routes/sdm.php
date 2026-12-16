<?php

use App\Http\Controllers\CutiController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\HonorController;
use App\Http\Controllers\JabatanController;
use App\Http\Controllers\JenisCutiController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PresensiController;
use App\Http\Controllers\RiwayatJabatanController;
use App\Http\Controllers\RiwayatPendidikanController;
use App\Http\Controllers\SaldoCutiController;
use App\Http\Controllers\UnitKerjaController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('sdm')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Master SDM: hanya super admin dan admin SDM
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_sdm')->group(function () {
        Route::get('unit-kerja', [UnitKerjaController::class, 'index'])->name('sdm.unit-kerja.index');
        Route::get('unit-kerja/create', [UnitKerjaController::class, 'create'])->name('sdm.unit-kerja.create');
        Route::post('unit-kerja', [UnitKerjaController::class, 'store'])->name('sdm.unit-kerja.store');
        Route::get('unit-kerja/{unit_kerja}/edit', [UnitKerjaController::class, 'edit'])->name('sdm.unit-kerja.edit');
        Route::put('unit-kerja/{unit_kerja}', [UnitKerjaController::class, 'update'])->name('sdm.unit-kerja.update');
        Route::delete('unit-kerja/{unit_kerja}', [UnitKerjaController::class, 'destroy'])->name('sdm.unit-kerja.destroy');

        Route::get('jabatan', [JabatanController::class, 'index'])->name('sdm.jabatan.index');
        Route::get('jabatan/create', [JabatanController::class, 'create'])->name('sdm.jabatan.create');
        Route::post('jabatan', [JabatanController::class, 'store'])->name('sdm.jabatan.store');
        Route::get('jabatan/{jabatan}/edit', [JabatanController::class, 'edit'])->name('sdm.jabatan.edit');
        Route::put('jabatan/{jabatan}', [JabatanController::class, 'update'])->name('sdm.jabatan.update');
        Route::delete('jabatan/{jabatan}', [JabatanController::class, 'destroy'])->name('sdm.jabatan.destroy');

        Route::get('jenis-cuti', [JenisCutiController::class, 'index'])->name('sdm.jenis-cuti.index');
        Route::get('jenis-cuti/create', [JenisCutiController::class, 'create'])->name('sdm.jenis-cuti.create');
        Route::post('jenis-cuti', [JenisCutiController::class, 'store'])->name('sdm.jenis-cuti.store');
        Route::get('jenis-cuti/{jenis_cuti}/edit', [JenisCutiController::class, 'edit'])->name('sdm.jenis-cuti.edit');
        Route::put('jenis-cuti/{jenis_cuti}', [JenisCutiController::class, 'update'])->name('sdm.jenis-cuti.update');
        Route::delete('jenis-cuti/{jenis_cuti}', [JenisCutiController::class, 'destroy'])->name('sdm.jenis-cuti.destroy');

        Route::get('saldo-cuti', [SaldoCutiController::class, 'index'])->name('sdm.saldo-cuti.index');
        Route::post('saldo-cuti', [SaldoCutiController::class, 'store'])->name('sdm.saldo-cuti.store');

        Route::get('pegawai/create', [PegawaiController::class, 'create'])->name('sdm.pegawai.create');
        Route::post('pegawai', [PegawaiController::class, 'store'])->name('sdm.pegawai.store');
        Route::get('pegawai/{pegawai}/edit', [PegawaiController::class, 'edit'])->whereNumber('pegawai')->name('sdm.pegawai.edit');
        Route::put('pegawai/{pegawai}', [PegawaiController::class, 'update'])->whereNumber('pegawai')->name('sdm.pegawai.update');
        Route::delete('pegawai/{pegawai}', [PegawaiController::class, 'destroy'])->whereNumber('pegawai')->name('sdm.pegawai.destroy');

        Route::post('pegawai/{pegawai}/riwayat-jabatan', [RiwayatJabatanController::class, 'store'])->name('sdm.riwayat-jabatan.store');
        Route::delete('riwayat-jabatan/{riwayatJabatan}', [RiwayatJabatanController::class, 'destroy'])->name('sdm.riwayat-jabatan.destroy');
        Route::post('pegawai/{pegawai}/riwayat-pendidikan', [RiwayatPendidikanController::class, 'store'])->name('sdm.riwayat-pendidikan.store');
        Route::delete('riwayat-pendidikan/{riwayatPendidikan}', [RiwayatPendidikanController::class, 'destroy'])->name('sdm.riwayat-pendidikan.destroy');

        Route::get('presensi/harian', [PresensiController::class, 'harian'])->name('sdm.presensi.harian');
        Route::post('presensi/harian', [PresensiController::class, 'simpanHarian'])->name('sdm.presensi.simpan-harian');

        Route::get('honor/tarif', [HonorController::class, 'tarif'])->name('sdm.honor.tarif');
        Route::put('honor/tarif', [HonorController::class, 'tarifUpdate'])->name('sdm.honor.tarif.update');

        Route::post('cuti/{cuti}/setujui', [CutiController::class, 'setujui'])->name('sdm.cuti.setujui');
        Route::post('cuti/{cuti}/tolak', [CutiController::class, 'tolak'])->name('sdm.cuti.tolak');
    });

    /*
    |--------------------------------------------------------------------------
    | Lihat pegawai, presensi, cuti, dan honor
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_sdm|operator_prodi|dosen')->group(function () {
        Route::get('pegawai', [PegawaiController::class, 'index'])->name('sdm.pegawai.index');
        Route::post('dosen/sinkron-akun', [DosenController::class, 'sinkronkanAkun'])->name('sdm.dosen.sinkron-akun');
        Route::get('pegawai/csv', [PegawaiController::class, 'eksporCsv'])->name('sdm.pegawai.csv');
        Route::get('pegawai/xlsx', [PegawaiController::class, 'eksporXlsx'])->name('sdm.pegawai.xlsx');
        Route::get('pegawai/{pegawai}', [PegawaiController::class, 'show'])->whereNumber('pegawai')->name('sdm.pegawai.show');

        Route::get('presensi', [PresensiController::class, 'index'])->name('sdm.presensi.index');
        Route::get('presensi/csv', [PresensiController::class, 'eksporCsv'])->name('sdm.presensi.csv');
        Route::get('presensi/xlsx', [PresensiController::class, 'eksporXlsx'])->name('sdm.presensi.xlsx');

        Route::get('cuti', [CutiController::class, 'index'])->name('sdm.cuti.index');
        Route::get('cuti/create', [CutiController::class, 'create'])->name('sdm.cuti.create');
        Route::post('cuti', [CutiController::class, 'store'])->name('sdm.cuti.store');
        Route::get('cuti/{cuti}', [CutiController::class, 'show'])->whereNumber('cuti')->name('sdm.cuti.show');
        Route::post('cuti/{cuti}/rekomendasi', [CutiController::class, 'rekomendasi'])->whereNumber('cuti')->name('sdm.cuti.rekomendasi');

        Route::get('honor', [HonorController::class, 'index'])->name('sdm.honor.index');
        Route::get('honor/per-prodi', [HonorController::class, 'perProdi'])->name('sdm.honor.per-prodi');
        Route::get('honor/per-prodi/csv', [HonorController::class, 'eksporCsvPerProdi'])->name('sdm.honor.per-prodi.csv');
        Route::get('honor/per-prodi/xlsx', [HonorController::class, 'eksporXlsxPerProdi'])->name('sdm.honor.per-prodi.xlsx');
        Route::get('honor/bulanan', [HonorController::class, 'bulanan'])->name('sdm.honor.bulanan');
        Route::get('honor/csv', [HonorController::class, 'eksporCsv'])->name('sdm.honor.csv');
        Route::get('honor/xlsx', [HonorController::class, 'eksporXlsx'])->name('sdm.honor.xlsx');
        Route::get('honor/cetak', [HonorController::class, 'cetak'])->name('sdm.honor.cetak');
        Route::get('honor/pdf', [HonorController::class, 'pdf'])->name('sdm.honor.pdf');
    });
});
