<?php

use App\Http\Controllers\RepositoriController;
use Illuminate\Support\Facades\Route;

Route::get('/repositori/publik', [RepositoriController::class, 'publikIndex'])->name('repositori.publik.index');
Route::get('/repositori/publik/{karya}', [RepositoriController::class, 'publikShow'])->whereNumber('karya')->name('repositori.publik.show');
Route::get('/repositori/verifikasi/{token}', [RepositoriController::class, 'verifikasiToken'])->name('repositori.verifikasi.token');

Route::middleware('auth')->group(function () {
    Route::get('/repositori', [RepositoriController::class, 'index'])->name('repositori.index');
    Route::get('/repositori/create', [RepositoriController::class, 'create'])->name('repositori.create');
    Route::post('/repositori', [RepositoriController::class, 'store'])->name('repositori.store');
    Route::get('/repositori/admin', [RepositoriController::class, 'admin'])->name('repositori.admin.index');
    Route::get('/repositori/admin/export/csv', [RepositoriController::class, 'exportCsv'])->name('repositori.export.csv');
    Route::get('/repositori/admin/export/xlsx', [RepositoriController::class, 'exportXlsx'])->name('repositori.export.xlsx');

    Route::get('/repositori/{karya}', [RepositoriController::class, 'show'])->whereNumber('karya')->name('repositori.show');
    Route::get('/repositori/{karya}/edit', [RepositoriController::class, 'edit'])->whereNumber('karya')->name('repositori.edit');
    Route::put('/repositori/{karya}', [RepositoriController::class, 'update'])->whereNumber('karya')->name('repositori.update');
    Route::delete('/repositori/{karya}', [RepositoriController::class, 'destroy'])->whereNumber('karya')->name('repositori.destroy');

    Route::get('/repositori/{karya}/viewer', [RepositoriController::class, 'viewer'])->whereNumber('karya')->name('repositori.viewer');
    Route::get('/repositori/{karya}/lihat', [RepositoriController::class, 'viewer'])->whereNumber('karya')->name('repositori.lihat');
    Route::get('/repositori/{karya}/stream', [RepositoriController::class, 'stream'])->whereNumber('karya')->name('repositori.stream');
    Route::get('/repositori/{karya}/unduh', [RepositoriController::class, 'download'])->whereNumber('karya')->name('repositori.download');

    Route::post('/repositori/{karya}/verifikasi', [RepositoriController::class, 'verifikasi'])->whereNumber('karya')->name('repositori.verifikasi');
    Route::post('/repositori/{karya}/uji-akses', [RepositoriController::class, 'ujiAkses'])->whereNumber('karya')->name('repositori.uji-akses');
    Route::post('/repositori/{karya}/arsip', [RepositoriController::class, 'arsip'])->whereNumber('karya')->name('repositori.arsip');
});
