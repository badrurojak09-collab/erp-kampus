<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\FakultasController;
use App\Http\Controllers\FeederSyncController;
use App\Http\Controllers\GaleriCetakController;
use App\Http\Controllers\ImporDataController;
use App\Http\Controllers\KontenWebsiteController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\PengaturanSistemController;
use App\Http\Controllers\ProdiController;
use App\Http\Controllers\TahunAkademikController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BerandaController::class, 'index'])->name('beranda');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dasbor', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/ubah-kata-sandi', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/ubah-kata-sandi', [PasswordController::class, 'update'])->name('password.update');

    Route::middleware('role:super_admin')->group(function () {
        Route::get('/pengaturan-sistem', [PengaturanSistemController::class, 'edit'])->name('pengaturan-sistem.edit');
        Route::put('/pengaturan-sistem', [PengaturanSistemController::class, 'update'])->name('pengaturan-sistem.update');
        Route::post('/pengaturan-sistem/google-drive/tes', [PengaturanSistemController::class, 'tesGoogleDrive'])->name('pengaturan-sistem.google-drive.tes');
        Route::post('/pengaturan-sistem/google-drive/sinkron', [PengaturanSistemController::class, 'sinkronGoogleDrive'])->name('pengaturan-sistem.google-drive.sinkron');
        Route::post('/pengaturan-sistem/feeder/tes', [PengaturanSistemController::class, 'tesFeeder'])->name('pengaturan-sistem.feeder.tes');

        Route::get('/sinkron-pddikti', [FeederSyncController::class, 'index'])->name('feeder.index');
        Route::get('/sinkron-pddikti/pemeriksaan', [FeederSyncController::class, 'preflight'])->name('feeder.preflight');
        Route::get('/sinkron-pddikti/pemeriksaan/xlsx', [FeederSyncController::class, 'preflightXlsx'])->name('feeder.preflight.xlsx');
        Route::post('/sinkron-pddikti', [FeederSyncController::class, 'sinkron'])->name('feeder.sinkron');
        Route::put('/sinkron-pddikti/mapping', [FeederSyncController::class, 'simpanMapping'])->name('feeder.mapping');

        Route::get('/galeri-cetak', [GaleriCetakController::class, 'index'])->name('galeri-cetak.index');
        Route::get('/galeri-cetak/{dokumen}/pratinjau', [GaleriCetakController::class, 'pratinjau'])->name('galeri-cetak.pratinjau');

        Route::get('/konten-website', [KontenWebsiteController::class, 'edit'])->name('konten-website.edit');
        Route::put('/konten-website', [KontenWebsiteController::class, 'update'])->name('konten-website.update');

        Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
        Route::post('/backup', [BackupController::class, 'store'])->name('backup.store');
        Route::get('/backup/{berkas}/unduh', [BackupController::class, 'download'])->name('backup.download');
    });

    Route::middleware('role:super_admin|admin_akademik')->group(function () {
        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
        Route::get('/audit-log/xlsx', [AuditLogController::class, 'xlsx'])->name('audit-log.xlsx');
    });
});

/*
|--------------------------------------------------------------------------
| Master data: semua peran internal boleh melihat daftar
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:super_admin|admin_akademik|operator_prodi'])
    ->prefix('master')
    ->group(function () {
        Route::get('fakultas', [FakultasController::class, 'index'])->name('fakultas.index');
        Route::get('program-studi', [ProdiController::class, 'index'])->name('prodi.index');
        Route::get('tahun-akademik', [TahunAkademikController::class, 'index'])->name('tahun-akademik.index');
        Route::get('mahasiswa', [MahasiswaController::class, 'index'])->name('mahasiswa.index');
        Route::get('mahasiswa/csv', [MahasiswaController::class, 'eksporCsv'])->name('mahasiswa.csv');
        Route::get('mahasiswa/xlsx', [MahasiswaController::class, 'eksporXlsx'])->name('mahasiswa.xlsx');
        Route::get('dosen', [DosenController::class, 'index'])->name('dosen.index');
        Route::get('mata-kuliah', [MataKuliahController::class, 'index'])->name('mata-kuliah.index');
    });

/*
|--------------------------------------------------------------------------
| Master data: hanya super admin dan admin akademik boleh mengubah
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:super_admin|admin_akademik'])
    ->prefix('master')
    ->group(function () {
        Route::get('fakultas/create', [FakultasController::class, 'create'])->name('fakultas.create');
        Route::post('fakultas', [FakultasController::class, 'store'])->name('fakultas.store');
        Route::get('fakultas/{fakultas}/edit', [FakultasController::class, 'edit'])->name('fakultas.edit');
        Route::put('fakultas/{fakultas}', [FakultasController::class, 'update'])->name('fakultas.update');
        Route::delete('fakultas/{fakultas}', [FakultasController::class, 'destroy'])->name('fakultas.destroy');

        Route::get('program-studi/create', [ProdiController::class, 'create'])->name('prodi.create');
        Route::post('program-studi', [ProdiController::class, 'store'])->name('prodi.store');
        Route::get('program-studi/{prodi}/edit', [ProdiController::class, 'edit'])->name('prodi.edit');
        Route::put('program-studi/{prodi}', [ProdiController::class, 'update'])->name('prodi.update');
        Route::delete('program-studi/{prodi}', [ProdiController::class, 'destroy'])->name('prodi.destroy');
        Route::post('program-studi/{prodi}/toggle', [ProdiController::class, 'toggleAktif'])->name('prodi.toggle');
        Route::post('program-studi/{prodi}/toggle-aktif', [ProdiController::class, 'toggleAktif'])->name('prodi.toggle-aktif');
        Route::post('program-studi/{prodi}/toggleAktif', [ProdiController::class, 'toggleAktif'])->name('prodi.toggleAktif');
        Route::post('program-studi/{prodi}/aktifkan', [ProdiController::class, 'aktifkan'])->name('prodi.aktifkan');
        Route::post('program-studi/{prodi}/nonaktifkan', [ProdiController::class, 'nonaktifkan'])->name('prodi.nonaktifkan');
        Route::post('program-studi/{prodi}/aktif', [ProdiController::class, 'aktifkan'])->name('prodi.aktif');
        Route::post('program-studi/{prodi}/status', [ProdiController::class, 'toggleAktif'])->name('prodi.status');

        Route::get('tahun-akademik/create', [TahunAkademikController::class, 'create'])->name('tahun-akademik.create');
        Route::post('tahun-akademik', [TahunAkademikController::class, 'store'])->name('tahun-akademik.store');
        Route::get('tahun-akademik/{tahun_akademik}/edit', [TahunAkademikController::class, 'edit'])->name('tahun-akademik.edit');
        Route::put('tahun-akademik/{tahun_akademik}', [TahunAkademikController::class, 'update'])->name('tahun-akademik.update');
        Route::delete('tahun-akademik/{tahun_akademik}', [TahunAkademikController::class, 'destroy'])->name('tahun-akademik.destroy');

        Route::get('mahasiswa/create', [MahasiswaController::class, 'create'])->name('mahasiswa.create');
        Route::post('mahasiswa', [MahasiswaController::class, 'store'])->name('mahasiswa.store');
        Route::get('mahasiswa/{mahasiswa}/edit', [MahasiswaController::class, 'edit'])->name('mahasiswa.edit');
        Route::put('mahasiswa/{mahasiswa}', [MahasiswaController::class, 'update'])->name('mahasiswa.update');
        Route::delete('mahasiswa/{mahasiswa}', [MahasiswaController::class, 'destroy'])->name('mahasiswa.destroy');

        Route::get('dosen/create', [DosenController::class, 'create'])->name('dosen.create');
        Route::post('dosen', [DosenController::class, 'store'])->name('dosen.store');
        Route::get('dosen/{dosen}/edit', [DosenController::class, 'edit'])->name('dosen.edit');
        Route::put('dosen/{dosen}', [DosenController::class, 'update'])->name('dosen.update');
        Route::delete('dosen/{dosen}', [DosenController::class, 'destroy'])->name('dosen.destroy');

        Route::get('mata-kuliah/create', [MataKuliahController::class, 'create'])->name('mata-kuliah.create');
        Route::post('mata-kuliah', [MataKuliahController::class, 'store'])->name('mata-kuliah.store');
        Route::get('mata-kuliah/{mata_kuliah}/edit', [MataKuliahController::class, 'edit'])->name('mata-kuliah.edit');
        Route::put('mata-kuliah/{mata_kuliah}', [MataKuliahController::class, 'update'])->name('mata-kuliah.update');
        Route::delete('mata-kuliah/{mata_kuliah}', [MataKuliahController::class, 'destroy'])->name('mata-kuliah.destroy');
    });

/*
|--------------------------------------------------------------------------
| Impor data master dari CSV (super admin dan admin akademik)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:super_admin|admin_akademik'])
    ->prefix('master/impor')
    ->group(function () {
        Route::get('/', [ImporDataController::class, 'index'])->name('master.impor.index');
        Route::get('templat/{jenis}', [ImporDataController::class, 'template'])
            ->whereIn('jenis', ['mahasiswa', 'dosen', 'mata-kuliah'])
            ->name('master.impor.template');
        Route::post('{jenis}', [ImporDataController::class, 'proses'])
            ->whereIn('jenis', ['mahasiswa', 'dosen', 'mata-kuliah'])
            ->name('master.impor.proses');
    });

require __DIR__.'/siakad.php';
require __DIR__.'/keuangan.php';
require __DIR__.'/sdm.php';
require __DIR__.'/penunjang.php';
require __DIR__.'/pmb.php';
require __DIR__.'/spmi.php';
require __DIR__.'/skripsi.php';
require __DIR__.'/mbkm.php';
require __DIR__.'/lms.php';
require __DIR__.'/repositori.php';
require __DIR__.'/cms.php';
require __DIR__.'/obe.php';
