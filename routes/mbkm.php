<?php

use App\Http\Controllers\BlokAkademikController;
use App\Http\Controllers\MbkmController;
use App\Http\Controllers\RplController;
use Illuminate\Support\Facades\Route;

Route::get('verifikasi-mbkm/{token}', [MbkmController::class, 'verifikasi'])->name('mbkm.verifikasi');
Route::get('verifikasi-rpl/{token}', [RplController::class, 'verifikasi'])->name('rpl.verifikasi');

Route::middleware('auth')->prefix('mbkm')->name('mbkm.')->group(function () {
    Route::middleware('role:super_admin|admin_akademik|dosen|mahasiswa')->group(function () {
        Route::get('/', [MbkmController::class, 'index'])->name('index');
        Route::get('program/{program}', [MbkmController::class, 'showProgram'])->whereNumber('program')->name('program.show');
        Route::get('pendaftaran/{pendaftar}', [MbkmController::class, 'showPendaftaran'])->whereNumber('pendaftar')->name('pendaftaran.show');
        Route::get('pendaftaran/{pendaftar}/surat-keterangan/cetak', [MbkmController::class, 'suratCetak'])->whereNumber('pendaftar')->name('surat.cetak');
        Route::get('pendaftaran/{pendaftar}/surat-keterangan/pdf', [MbkmController::class, 'suratPdf'])->whereNumber('pendaftar')->name('surat.pdf');
    });

    Route::middleware('role:mahasiswa')->group(function () {
        Route::post('program/{program}/daftar', [MbkmController::class, 'daftar'])->whereNumber('program')->name('daftar');
        Route::post('pendaftaran/{pendaftar}/aktivitas', [MbkmController::class, 'tambahAktivitas'])->whereNumber('pendaftar')->name('aktivitas.store');
        Route::get('transkrip', [MbkmController::class, 'transkrip'])->name('transkrip');
    });

    Route::middleware('role:super_admin|admin_akademik')->group(function () {
        Route::get('program/create', [MbkmController::class, 'create'])->name('program.create');
        Route::post('program', [MbkmController::class, 'store'])->name('program.store');
        Route::get('program/{program}/edit', [MbkmController::class, 'edit'])->whereNumber('program')->name('program.edit');
        Route::put('program/{program}', [MbkmController::class, 'update'])->whereNumber('program')->name('program.update');
        Route::delete('program/{program}', [MbkmController::class, 'destroy'])->whereNumber('program')->name('program.destroy');

        Route::post('pendaftaran/{pendaftar}/terima', [MbkmController::class, 'terima'])->whereNumber('pendaftar')->name('terima');
        Route::post('pendaftaran/{pendaftar}/tolak', [MbkmController::class, 'tolak'])->whereNumber('pendaftar')->name('tolak');
        Route::post('pendaftaran/{pendaftar}/mulai', [MbkmController::class, 'mulai'])->whereNumber('pendaftar')->name('mulai');
        Route::post('pendaftaran/{pendaftar}/konversi', [MbkmController::class, 'tambahKonversi'])->whereNumber('pendaftar')->name('konversi.store');
        Route::post('konversi/{konversi}/sahkan', [MbkmController::class, 'sahkanKonversi'])->whereNumber('konversi')->name('konversi.sahkan');
        Route::post('konversi/{konversi}/tolak', [MbkmController::class, 'tolakKonversi'])->whereNumber('konversi')->name('konversi.tolak');

        Route::get('laporan', [MbkmController::class, 'laporan'])->name('laporan');
        Route::get('laporan/xlsx', [MbkmController::class, 'laporanXlsx'])->name('laporan.xlsx');
    });

    Route::middleware('role:super_admin|admin_akademik|dosen|mahasiswa')->group(function () {
        Route::post('pendaftaran/{pendaftar}/selesai', [MbkmController::class, 'selesai'])->whereNumber('pendaftar')->name('selesai');
        Route::post('aktivitas/{aktivitas}/catatan', [MbkmController::class, 'catatanDosen'])->whereNumber('aktivitas')->name('aktivitas.catatan');
        Route::post('konversi/{konversi}/nilai', [MbkmController::class, 'nilaiKonversi'])->whereNumber('konversi')->name('konversi.nilai');
    });
});

Route::middleware('auth')->prefix('rpl')->name('rpl.')->group(function () {
    Route::middleware('role:super_admin|admin_akademik|dosen|mahasiswa')->group(function () {
        Route::get('/', [RplController::class, 'index'])->name('index');
        Route::get('{pengajuan}', [RplController::class, 'show'])->whereNumber('pengajuan')->name('show');
        Route::get('{pengajuan}/berita-acara/cetak', [RplController::class, 'beritaAcaraCetak'])->whereNumber('pengajuan')->name('berita-acara.cetak');
        Route::get('{pengajuan}/berita-acara/pdf', [RplController::class, 'beritaAcaraPdf'])->whereNumber('pengajuan')->name('berita-acara.pdf');
    });

    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('ajukan', [RplController::class, 'create'])->name('create');
        Route::post('/', [RplController::class, 'store'])->name('store');
    });

    Route::middleware('role:super_admin|admin_akademik|dosen')->group(function () {
        Route::post('mata-kuliah/{item}/nilai', [RplController::class, 'nilaiItem'])->whereNumber('item')->name('nilai');
    });

    Route::middleware('role:super_admin|admin_akademik')->group(function () {
        Route::get('laporan', [RplController::class, 'laporan'])->name('laporan');
        Route::get('laporan/xlsx', [RplController::class, 'laporanXlsx'])->name('laporan.xlsx');
        Route::post('{pengajuan}/asesor', [RplController::class, 'tetapkanAsesor'])->whereNumber('pengajuan')->name('asesor');
        Route::post('{pengajuan}/setujui', [RplController::class, 'setujui'])->whereNumber('pengajuan')->name('setujui');
        Route::post('{pengajuan}/tolak', [RplController::class, 'tolak'])->whereNumber('pengajuan')->name('tolak');
    });
});

Route::middleware('auth')->prefix('blok-akademik')->name('blok-akademik.')->group(function () {
    Route::middleware('role:super_admin|admin_akademik|operator_prodi|dosen|mahasiswa')->group(function () {
        Route::get('/', [BlokAkademikController::class, 'index'])->name('index');
    });

    Route::middleware('role:super_admin|admin_akademik')->group(function () {
        Route::post('/', [BlokAkademikController::class, 'store'])->name('store');
        Route::put('{blokAkademik}', [BlokAkademikController::class, 'update'])->whereNumber('blokAkademik')->name('update');
        Route::delete('{blokAkademik}', [BlokAkademikController::class, 'destroy'])->whereNumber('blokAkademik')->name('destroy');
    });
});
