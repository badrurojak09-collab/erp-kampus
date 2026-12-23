<?php

use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BeritaPublikController;
use App\Http\Controllers\Cms\CmsArtikelController;
use App\Http\Controllers\Cms\CmsFasilitasController;
use App\Http\Controllers\Cms\CmsPengaturanController;
use App\Http\Controllers\Cms\CmsProdiTampilController;
use App\Http\Controllers\Cms\CmsStatistikController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Berita & Agenda publik (tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('/berita', [BeritaPublikController::class, 'index'])->name('berita.index');
Route::get('/berita/{slug}', [BeritaPublikController::class, 'show'])->name('berita.show');

/*
|--------------------------------------------------------------------------
| Manajemen konten halaman depan (khusus super admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:super_admin'])
    ->prefix('cms')
    ->name('cms.')
    ->group(function (): void {
        Route::get('pratinjau', [BerandaController::class, 'pratinjau'])->name('pratinjau');

        Route::get('pengaturan', [CmsPengaturanController::class, 'edit'])->name('pengaturan.edit');
        Route::put('pengaturan', [CmsPengaturanController::class, 'update'])->name('pengaturan.update');

        Route::get('statistik', [CmsStatistikController::class, 'index'])->name('statistik.index');
        Route::post('statistik', [CmsStatistikController::class, 'store'])->name('statistik.store');
        Route::put('statistik/{statistik}', [CmsStatistikController::class, 'update'])->whereNumber('statistik')->name('statistik.update');
        Route::delete('statistik/{statistik}', [CmsStatistikController::class, 'destroy'])->whereNumber('statistik')->name('statistik.destroy');

        Route::get('program-studi', [CmsProdiTampilController::class, 'index'])->name('prodi.index');
        Route::put('program-studi/{prodi}', [CmsProdiTampilController::class, 'update'])->whereNumber('prodi')->name('prodi.update');

        Route::get('fasilitas', [CmsFasilitasController::class, 'index'])->name('fasilitas.index');
        Route::get('fasilitas/create', [CmsFasilitasController::class, 'create'])->name('fasilitas.create');
        Route::post('fasilitas', [CmsFasilitasController::class, 'store'])->name('fasilitas.store');
        Route::get('fasilitas/{fasilitas}/edit', [CmsFasilitasController::class, 'edit'])->whereNumber('fasilitas')->name('fasilitas.edit');
        Route::put('fasilitas/{fasilitas}', [CmsFasilitasController::class, 'update'])->whereNumber('fasilitas')->name('fasilitas.update');
        Route::delete('fasilitas/{fasilitas}', [CmsFasilitasController::class, 'destroy'])->whereNumber('fasilitas')->name('fasilitas.destroy');

        Route::get('artikel', [CmsArtikelController::class, 'index'])->name('artikel.index');
        Route::get('artikel/create', [CmsArtikelController::class, 'create'])->name('artikel.create');
        Route::post('artikel', [CmsArtikelController::class, 'store'])->name('artikel.store');
        Route::get('artikel/{artikel}/edit', [CmsArtikelController::class, 'edit'])->whereNumber('artikel')->name('artikel.edit');
        Route::put('artikel/{artikel}', [CmsArtikelController::class, 'update'])->whereNumber('artikel')->name('artikel.update');
        Route::delete('artikel/{artikel}', [CmsArtikelController::class, 'destroy'])->whereNumber('artikel')->name('artikel.destroy');
    });
