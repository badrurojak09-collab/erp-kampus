<?php

use App\Http\Controllers\ObeCapaianController;
use App\Http\Controllers\ObeCplController;
use App\Http\Controllers\ObeCpmkController;
use App\Http\Controllers\ObeLaporanController;
use App\Http\Controllers\ObeProfilLulusanController;
use App\Http\Controllers\ObeRpsController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('obe')->name('obe.')->group(function () {
    Route::get('profil', [ObeProfilLulusanController::class, 'index'])->name('profil.index');
    Route::get('profil/create', [ObeProfilLulusanController::class, 'create'])->name('profil.create');
    Route::post('profil', [ObeProfilLulusanController::class, 'store'])->name('profil.store');
    Route::get('profil/{profil}/edit', [ObeProfilLulusanController::class, 'edit'])->name('profil.edit');
    Route::put('profil/{profil}', [ObeProfilLulusanController::class, 'update'])->name('profil.update');
    Route::delete('profil/{profil}', [ObeProfilLulusanController::class, 'destroy'])->name('profil.destroy');

    Route::get('cpl', [ObeCplController::class, 'index'])->name('cpl.index');
    Route::get('cpl/create', [ObeCplController::class, 'create'])->name('cpl.create');
    Route::post('cpl', [ObeCplController::class, 'store'])->name('cpl.store');
    Route::get('cpl/{cpl}/edit', [ObeCplController::class, 'edit'])->name('cpl.edit');
    Route::put('cpl/{cpl}', [ObeCplController::class, 'update'])->name('cpl.update');
    Route::delete('cpl/{cpl}', [ObeCplController::class, 'destroy'])->name('cpl.destroy');
    Route::get('cpl/{cpl}/matriks', [ObeCplController::class, 'matriks'])->name('cpl.matriks');
    Route::post('cpl/{cpl}/matriks', [ObeCplController::class, 'simpanMatriks'])->name('cpl.matriks.simpan');

    Route::get('cpmk', [ObeCpmkController::class, 'index'])->name('cpmk.index');
    Route::get('cpmk/create', [ObeCpmkController::class, 'create'])->name('cpmk.create');
    Route::post('cpmk', [ObeCpmkController::class, 'store'])->name('cpmk.store');
    Route::get('cpmk/{cpmk}/edit', [ObeCpmkController::class, 'edit'])->name('cpmk.edit');
    Route::put('cpmk/{cpmk}', [ObeCpmkController::class, 'update'])->name('cpmk.update');
    Route::delete('cpmk/{cpmk}', [ObeCpmkController::class, 'destroy'])->name('cpmk.destroy');
    Route::get('cpmk/{cpmk}/cpl', [ObeCpmkController::class, 'cpl'])->name('cpmk.cpl');
    Route::post('cpmk/{cpmk}/cpl', [ObeCpmkController::class, 'simpanCpl'])->name('cpmk.cpl.simpan');
    Route::post('cpmk/{cpmk}/sub', [ObeCpmkController::class, 'storeSub'])->name('cpmk.sub.store');
    Route::delete('sub-cpmk/{sub}', [ObeCpmkController::class, 'destroySub'])->name('cpmk.sub.destroy');
    Route::post('sub-cpmk/{sub}/indikator', [ObeCpmkController::class, 'storeIndikator'])->name('cpmk.indikator.store');
    Route::delete('indikator/{indikator}', [ObeCpmkController::class, 'destroyIndikator'])->name('cpmk.indikator.destroy');

    Route::middleware('role:super_admin|admin_akademik|operator_prodi|dosen')->group(function () {
        Route::get('rps', [ObeRpsController::class, 'index'])->name('rps.index');
        Route::get('rps/create', [ObeRpsController::class, 'create'])->name('rps.create');
        Route::post('rps', [ObeRpsController::class, 'store'])->name('rps.store');
        Route::get('rps/{rps}/edit', [ObeRpsController::class, 'edit'])->name('rps.edit');
        Route::put('rps/{rps}', [ObeRpsController::class, 'update'])->name('rps.update');
        Route::delete('rps/{rps}', [ObeRpsController::class, 'destroy'])->name('rps.destroy');
        Route::post('rps/{rps}/salin', [ObeRpsController::class, 'copy'])->name('rps.copy');
        Route::get('rps/{rps}/pdf', [ObeRpsController::class, 'pdf'])->name('rps.pdf');
        Route::post('rps/{rps}/pertemuan', [ObeRpsController::class, 'storePertemuan'])->name('rps.pertemuan.store');
        Route::delete('rps-pertemuan/{pertemuan}', [ObeRpsController::class, 'destroyPertemuan'])->name('rps.pertemuan.destroy');
    });

    Route::middleware('role:super_admin|admin_akademik|operator_prodi|dosen')->group(function () {
        Route::get('capaian/kelas/{kelas}', [ObeCapaianController::class, 'kelas'])->name('capaian.kelas');
        Route::get('capaian/mapping/{kelas}', [ObeCapaianController::class, 'mapping'])->name('capaian.mapping');
        Route::post('capaian/mapping/{kelas}', [ObeCapaianController::class, 'simpanMapping'])->name('capaian.mapping.simpan');
    });
    Route::middleware('role:super_admin|admin_akademik|operator_prodi')->group(function () {
        Route::get('capaian/prodi', [ObeCapaianController::class, 'prodi'])->name('capaian.prodi');
    });
    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('capaian/saya', [ObeCapaianController::class, 'mahasiswa'])->name('capaian.mahasiswa');
    });

    Route::middleware('role:super_admin|admin_akademik|operator_prodi')->group(function () {
        Route::get('laporan', [ObeLaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/pdf', [ObeLaporanController::class, 'pdf'])->name('laporan.pdf');
        Route::get('laporan/xlsx', [ObeLaporanController::class, 'xlsx'])->name('laporan.xlsx');
        Route::get('laporan/csv', [ObeLaporanController::class, 'csv'])->name('laporan.csv');
    });
});
