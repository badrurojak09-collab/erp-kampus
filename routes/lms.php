<?php

use App\Http\Controllers\LmsKelasController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('lms')->name('lms.')->group(function () {
    Route::get('kelas', [LmsKelasController::class, 'index'])->name('kelas.index');
    Route::get('kelas/{kelas}', [LmsKelasController::class, 'show'])->whereNumber('kelas')->name('kelas.show');

    Route::middleware('role:super_admin|admin_akademik|operator_prodi|dosen')->group(function () {
        Route::post('kelas/{kelas}/materi', [LmsKelasController::class, 'storeMateri'])->whereNumber('kelas')->name('materi.store');
        Route::get('kelas/{kelas}/materi/{materi}/edit', [LmsKelasController::class, 'edit'])->whereNumber('kelas')->whereNumber('materi')->name('materi.edit');
        Route::put('kelas/{kelas}/materi/{materi}', [LmsKelasController::class, 'updateMateri'])->whereNumber('kelas')->whereNumber('materi')->name('materi.update');
        Route::delete('kelas/{kelas}/materi/{materi}', [LmsKelasController::class, 'destroyMateri'])->whereNumber('kelas')->whereNumber('materi')->name('materi.destroy');
        Route::patch('kelas/{kelas}/materi/{materi}/terbit', [LmsKelasController::class, 'toggleMateri'])->whereNumber('kelas')->whereNumber('materi')->name('materi.toggle');
        Route::post('kelas/{kelas}/pengumuman', [LmsKelasController::class, 'storePengumuman'])->whereNumber('kelas')->name('pengumuman.store');
        Route::delete('kelas/{kelas}/pengumuman/{pengumuman}', [LmsKelasController::class, 'destroyPengumuman'])->whereNumber('kelas')->whereNumber('pengumuman')->name('pengumuman.destroy');
    });

    Route::get('materi/{materi}/unduh', [LmsKelasController::class, 'unduh'])->whereNumber('materi')->name('materi.unduh');
});
