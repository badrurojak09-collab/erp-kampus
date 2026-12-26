<?php

use App\Http\Controllers\LmsKelasController;
use App\Http\Controllers\LmsTugasController;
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

        Route::post('kelas/{kelas}/tugas', [LmsTugasController::class, 'store'])->whereNumber('kelas')->name('tugas.store');
        Route::get('kelas/{kelas}/tugas/{tugas}/edit', [LmsTugasController::class, 'edit'])->whereNumber('kelas')->whereNumber('tugas')->name('tugas.edit');
        Route::put('kelas/{kelas}/tugas/{tugas}', [LmsTugasController::class, 'update'])->whereNumber('kelas')->whereNumber('tugas')->name('tugas.update');
        Route::delete('kelas/{kelas}/tugas/{tugas}', [LmsTugasController::class, 'destroy'])->whereNumber('kelas')->whereNumber('tugas')->name('tugas.destroy');
        Route::patch('kelas/{kelas}/tugas/{tugas}/terbit', [LmsTugasController::class, 'toggle'])->whereNumber('kelas')->whereNumber('tugas')->name('tugas.toggle');
        Route::post('kelas/{kelas}/tugas/{tugas}/pengumpulan/{pengumpulan}/nilai', [LmsTugasController::class, 'nilai'])->whereNumber('kelas')->whereNumber('tugas')->whereNumber('pengumpulan')->name('tugas.nilai');
        Route::get('kelas/{kelas}/tugas/{tugas}/rekap', [LmsTugasController::class, 'rekap'])->whereNumber('kelas')->whereNumber('tugas')->name('tugas.rekap');
        Route::get('kelas/{kelas}/tugas/{tugas}/rekap/csv', [LmsTugasController::class, 'rekapCsv'])->whereNumber('kelas')->whereNumber('tugas')->name('tugas.rekap.csv');
        Route::get('kelas/{kelas}/tugas/{tugas}/rekap/xlsx', [LmsTugasController::class, 'rekapXlsx'])->whereNumber('kelas')->whereNumber('tugas')->name('tugas.rekap.xlsx');
    });

    Route::get('kelas/{kelas}/tugas/{tugas}', [LmsTugasController::class, 'show'])->whereNumber('kelas')->whereNumber('tugas')->name('tugas.show');
    Route::post('tugas/{tugas}/kumpul', [LmsTugasController::class, 'kumpul'])->whereNumber('tugas')->name('tugas.kumpul');
    Route::get('tugas/{tugas}/soal/unduh', [LmsTugasController::class, 'unduhSoal'])->whereNumber('tugas')->name('tugas.soal.unduh');
    Route::get('pengumpulan/{pengumpulan}/unduh', [LmsTugasController::class, 'unduhJawaban'])->whereNumber('pengumpulan')->name('pengumpulan.unduh');

    Route::get('materi/{materi}/unduh', [LmsKelasController::class, 'unduh'])->whereNumber('materi')->name('materi.unduh');
});
