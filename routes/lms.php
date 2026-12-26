<?php

use App\Http\Controllers\KemiripanController;
use App\Http\Controllers\LmsForumController;
use App\Http\Controllers\LmsKelasController;
use App\Http\Controllers\LmsKuisController;
use App\Http\Controllers\LmsNilaiController;
use App\Http\Controllers\LmsPresensiController;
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
        Route::post('kelas/{kelas}/tugas/{tugas}/pengumpulan/{pengumpulan}/cek-kemiripan', [KemiripanController::class, 'cekPengumpulan'])->whereNumber('kelas')->whereNumber('tugas')->whereNumber('pengumpulan')->name('tugas.cek-kemiripan');
        Route::get('kelas/{kelas}/tugas/{tugas}/rekap', [LmsTugasController::class, 'rekap'])->whereNumber('kelas')->whereNumber('tugas')->name('tugas.rekap');
        Route::get('kelas/{kelas}/tugas/{tugas}/rekap/csv', [LmsTugasController::class, 'rekapCsv'])->whereNumber('kelas')->whereNumber('tugas')->name('tugas.rekap.csv');
        Route::get('kelas/{kelas}/tugas/{tugas}/rekap/xlsx', [LmsTugasController::class, 'rekapXlsx'])->whereNumber('kelas')->whereNumber('tugas')->name('tugas.rekap.xlsx');

        Route::post('kelas/{kelas}/kuis', [LmsKuisController::class, 'store'])->whereNumber('kelas')->name('kuis.store');
        Route::get('kelas/{kelas}/kuis/{kuis}/edit', [LmsKuisController::class, 'edit'])->whereNumber('kelas')->whereNumber('kuis')->name('kuis.edit');
        Route::put('kelas/{kelas}/kuis/{kuis}', [LmsKuisController::class, 'update'])->whereNumber('kelas')->whereNumber('kuis')->name('kuis.update');
        Route::delete('kelas/{kelas}/kuis/{kuis}', [LmsKuisController::class, 'destroy'])->whereNumber('kelas')->whereNumber('kuis')->name('kuis.destroy');
        Route::patch('kelas/{kelas}/kuis/{kuis}/terbit', [LmsKuisController::class, 'toggle'])->whereNumber('kelas')->whereNumber('kuis')->name('kuis.toggle');
        Route::post('kelas/{kelas}/kuis/{kuis}/soal', [LmsKuisController::class, 'soalStore'])->whereNumber('kelas')->whereNumber('kuis')->name('kuis.soal.store');
        Route::put('kelas/{kelas}/kuis/{kuis}/soal/{soal}', [LmsKuisController::class, 'soalUpdate'])->whereNumber('kelas')->whereNumber('kuis')->whereNumber('soal')->name('kuis.soal.update');
        Route::delete('kelas/{kelas}/kuis/{kuis}/soal/{soal}', [LmsKuisController::class, 'soalDestroy'])->whereNumber('kelas')->whereNumber('kuis')->whereNumber('soal')->name('kuis.soal.destroy');
        Route::get('kelas/{kelas}/kuis/{kuis}/rekap', [LmsKuisController::class, 'rekap'])->whereNumber('kelas')->whereNumber('kuis')->name('kuis.rekap');
        Route::get('kelas/{kelas}/kuis/{kuis}/rekap/csv', [LmsKuisController::class, 'rekapCsv'])->whereNumber('kelas')->whereNumber('kuis')->name('kuis.rekap.csv');
        Route::get('kelas/{kelas}/kuis/{kuis}/rekap/xlsx', [LmsKuisController::class, 'rekapXlsx'])->whereNumber('kelas')->whereNumber('kuis')->name('kuis.rekap.xlsx');

        Route::patch('forum/{topik}/tutup', [LmsForumController::class, 'toggleTopik'])->whereNumber('topik')->name('forum.toggle');
        Route::patch('forum/{topik}/pin', [LmsForumController::class, 'pinTopik'])->whereNumber('topik')->name('forum.pin');
        Route::delete('kelas/{kelas}/forum/{topik}', [LmsForumController::class, 'destroyTopik'])->whereNumber('kelas')->whereNumber('topik')->name('forum.destroy');
        Route::get('kelas/{kelas}/forum/rekap/csv', [LmsForumController::class, 'rekapCsv'])->whereNumber('kelas')->name('forum.rekap.csv');
        Route::get('kelas/{kelas}/forum/rekap/xlsx', [LmsForumController::class, 'rekapXlsx'])->whereNumber('kelas')->name('forum.rekap.xlsx');

        Route::post('kelas/{kelas}/nilai/komponen/{komponen}/pemetaan', [LmsNilaiController::class, 'storePemetaan'])->whereNumber('kelas')->whereNumber('komponen')->name('nilai.pemetaan.store');
        Route::delete('kelas/{kelas}/nilai/komponen/{komponen}/pemetaan', [LmsNilaiController::class, 'destroyPemetaan'])->whereNumber('kelas')->whereNumber('komponen')->name('nilai.pemetaan.destroy');
        Route::get('kelas/{kelas}/nilai/komponen/{komponen}/pratinjau', [LmsNilaiController::class, 'pratinjau'])->whereNumber('kelas')->whereNumber('komponen')->name('nilai.pratinjau');
        Route::post('kelas/{kelas}/nilai/komponen/{komponen}/simpan', [LmsNilaiController::class, 'simpan'])->whereNumber('kelas')->whereNumber('komponen')->name('nilai.simpan');
        Route::get('kelas/{kelas}/nilai/rekap/csv', [LmsNilaiController::class, 'rekapCsv'])->whereNumber('kelas')->name('nilai.rekap.csv');
        Route::get('kelas/{kelas}/nilai/rekap/xlsx', [LmsNilaiController::class, 'rekapXlsx'])->whereNumber('kelas')->name('nilai.rekap.xlsx');

        Route::post('kelas/{kelas}/presensi/buka', [LmsPresensiController::class, 'buka'])->whereNumber('kelas')->name('presensi.buka');
        Route::get('presensi/sesi/{sesi}', [LmsPresensiController::class, 'sesi'])->whereNumber('sesi')->name('presensi.sesi');
        Route::patch('presensi/sesi/{sesi}/tutup', [LmsPresensiController::class, 'tutup'])->whereNumber('sesi')->name('presensi.tutup');
        Route::post('presensi/sesi/{sesi}/simpan', [LmsPresensiController::class, 'simpan'])->whereNumber('sesi')->name('presensi.simpan');
    });

    Route::get('kelas/{kelas}/kuis/{kuis}', [LmsKuisController::class, 'show'])->whereNumber('kelas')->whereNumber('kuis')->name('kuis.show');
    Route::get('kelas/{kelas}/tugas/{tugas}', [LmsTugasController::class, 'show'])->whereNumber('kelas')->whereNumber('tugas')->name('tugas.show');
    Route::post('tugas/{tugas}/kumpul', [LmsTugasController::class, 'kumpul'])->whereNumber('tugas')->name('tugas.kumpul');
    Route::get('tugas/{tugas}/soal/unduh', [LmsTugasController::class, 'unduhSoal'])->whereNumber('tugas')->name('tugas.soal.unduh');
    Route::get('pengumpulan/{pengumpulan}/unduh', [LmsTugasController::class, 'unduhJawaban'])->whereNumber('pengumpulan')->name('pengumpulan.unduh');

    Route::post('kuis/{kuis}/mulai', [LmsKuisController::class, 'mulai'])->whereNumber('kuis')->name('kuis.mulai');
    Route::get('kuis/{kuis}/percobaan/{percobaan}/kerjakan', [LmsKuisController::class, 'kerjakan'])->whereNumber('kuis')->whereNumber('percobaan')->name('kuis.kerjakan');
    Route::post('kuis/{kuis}/percobaan/{percobaan}/jawab', [LmsKuisController::class, 'jawab'])->whereNumber('kuis')->whereNumber('percobaan')->name('kuis.jawab');
    Route::post('kuis/{kuis}/percobaan/{percobaan}/selesai', [LmsKuisController::class, 'selesai'])->whereNumber('kuis')->whereNumber('percobaan')->name('kuis.selesai');
    Route::get('kuis/{kuis}/percobaan/{percobaan}/hasil', [LmsKuisController::class, 'hasil'])->whereNumber('kuis')->whereNumber('percobaan')->name('kuis.hasil');

    Route::get('kelas/{kelas}/forum', [LmsForumController::class, 'index'])->whereNumber('kelas')->name('forum.index');
    Route::post('kelas/{kelas}/forum', [LmsForumController::class, 'storeTopik'])->whereNumber('kelas')->name('forum.store');
    Route::get('forum/{topik}', [LmsForumController::class, 'show'])->whereNumber('topik')->name('forum.show');
    Route::post('forum/{topik}/balasan', [LmsForumController::class, 'storeBalasan'])->whereNumber('topik')->name('forum.balasan.store');
    Route::put('forum/balasan/{balasan}', [LmsForumController::class, 'updateBalasan'])->whereNumber('balasan')->name('forum.balasan.update');
    Route::delete('forum/balasan/{balasan}', [LmsForumController::class, 'destroyBalasan'])->whereNumber('balasan')->name('forum.balasan.destroy');
    Route::get('forum/topik/{topik}/unduh', [LmsForumController::class, 'unduhTopik'])->whereNumber('topik')->name('forum.topik.unduh');
    Route::get('forum/balasan/{balasan}/unduh', [LmsForumController::class, 'unduhBalasan'])->whereNumber('balasan')->name('forum.balasan.unduh');

    Route::get('kelas/{kelas}/nilai', [LmsNilaiController::class, 'index'])->whereNumber('kelas')->name('nilai.index');
    Route::get('kelas/{kelas}/presensi', [LmsPresensiController::class, 'index'])->whereNumber('kelas')->name('presensi.index');
    Route::get('presensi/sesi/{sesi}/masuk', [LmsPresensiController::class, 'masukForm'])->whereNumber('sesi')->name('presensi.masuk.form');
    Route::post('presensi/sesi/{sesi}/masuk', [LmsPresensiController::class, 'masuk'])->whereNumber('sesi')->name('presensi.masuk');

    Route::get('materi/{materi}/unduh', [LmsKelasController::class, 'unduh'])->whereNumber('materi')->name('materi.unduh');
});
