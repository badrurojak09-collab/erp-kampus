<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\BatasNilaiController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KhsController;
use App\Http\Controllers\KrsController;
use App\Http\Controllers\KurikulumController;
use App\Http\Controllers\NilaiKelasController;
use App\Http\Controllers\PemantauanKrsController;
use App\Http\Controllers\PersetujuanKrsController;
use App\Http\Controllers\TranskripController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('siakad')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Kurikulum
    |--------------------------------------------------------------------------
    */
    Route::get('kurikulum', [KurikulumController::class, 'index'])
        ->middleware('role:super_admin|admin_akademik|operator_prodi')
        ->name('kurikulum.index');

    Route::middleware('role:super_admin|admin_akademik')->group(function () {
        Route::get('kurikulum/create', [KurikulumController::class, 'create'])->name('kurikulum.create');
        Route::post('kurikulum', [KurikulumController::class, 'store'])->name('kurikulum.store');
        Route::get('kurikulum/{kurikulum}/edit', [KurikulumController::class, 'edit'])->name('kurikulum.edit');
        Route::put('kurikulum/{kurikulum}', [KurikulumController::class, 'update'])->name('kurikulum.update');
        Route::delete('kurikulum/{kurikulum}', [KurikulumController::class, 'destroy'])->name('kurikulum.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Kelas kuliah, absensi, dan nilai
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_akademik|operator_prodi|dosen')->group(function () {
        Route::get('kelas', [KelasController::class, 'index'])->name('kelas.index');
        Route::get('kelas/{kelas}', [KelasController::class, 'show'])->whereNumber('kelas')->name('kelas.show');
        Route::get('kelas/{kelas}/absensi/{pertemuan}', [AbsensiController::class, 'edit'])
            ->whereNumber('pertemuan')->name('absensi.edit');
        Route::put('kelas/{kelas}/absensi/{pertemuan}', [AbsensiController::class, 'update'])
            ->whereNumber('pertemuan')->name('absensi.update');
        Route::get('kelas/{kelas}/nilai', [NilaiKelasController::class, 'edit'])->name('nilai.edit');
        Route::put('kelas/{kelas}/nilai', [NilaiKelasController::class, 'update'])->name('nilai.update');
        Route::put('kelas/{kelas}/komponen-nilai', [NilaiKelasController::class, 'updateKomponen'])
            ->name('nilai.komponen');
    });

    Route::middleware('role:super_admin|admin_akademik|operator_prodi')->group(function () {
        Route::get('kelas/create', [KelasController::class, 'create'])->name('kelas.create');
        Route::post('kelas', [KelasController::class, 'store'])->name('kelas.store');
        Route::get('kelas/{kelas}/edit', [KelasController::class, 'edit'])->name('kelas.edit');
        Route::put('kelas/{kelas}', [KelasController::class, 'update'])->name('kelas.update');
        Route::delete('kelas/{kelas}', [KelasController::class, 'destroy'])->name('kelas.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | KRS mahasiswa
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('krs', [KrsController::class, 'index'])->name('krs.index');
        Route::post('krs/kelas', [KrsController::class, 'tambahKelas'])->name('krs.tambah');
        Route::delete('krs/kelas/{krsItem}', [KrsController::class, 'hapusKelas'])->name('krs.hapus');
        Route::post('krs/ajukan', [KrsController::class, 'ajukan'])->name('krs.ajukan');
    });

    /*
    |--------------------------------------------------------------------------
    | Persetujuan KRS oleh dosen wali
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_akademik|operator_prodi|dosen')->group(function () {
        Route::get('persetujuan-krs', [PersetujuanKrsController::class, 'index'])->name('persetujuan-krs.index');
        Route::get('persetujuan-krs/{krs}', [PemantauanKrsController::class, 'show'])->name('persetujuan-krs.show');
        Route::post('persetujuan-krs/{krs}/setujui', [PersetujuanKrsController::class, 'setujui'])
            ->name('persetujuan-krs.setujui');
        Route::post('persetujuan-krs/{krs}/tolak', [PersetujuanKrsController::class, 'tolak'])
            ->name('persetujuan-krs.tolak');
    });

    /*
    |--------------------------------------------------------------------------
    | Pemantauan KRS (admin dan operator prodi)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_akademik|operator_prodi')->group(function () {
        Route::get('pemantauan-krs', [PemantauanKrsController::class, 'index'])->name('pemantauan-krs.index');
        Route::get('pemantauan-krs/{krs}', [PemantauanKrsController::class, 'show'])->name('pemantauan-krs.show');
    });

    /*
    |--------------------------------------------------------------------------
    | KHS dan transkrip mahasiswa
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('khs', [KhsController::class, 'index'])->name('khs.index');
        Route::get('khs/cetak', [KhsController::class, 'cetak'])->name('khs.cetak');
        Route::get('khs/pdf', [KhsController::class, 'pdf'])->name('khs.pdf');
        Route::get('transkrip', [TranskripController::class, 'index'])->name('transkrip.index');
        Route::get('transkrip/cetak', [TranskripController::class, 'cetak'])->name('transkrip.cetak');
        Route::get('transkrip/pdf', [TranskripController::class, 'pdf'])->name('transkrip.pdf');
    });

    Route::middleware('role:super_admin|admin_akademik|operator_prodi')->group(function () {
        Route::get('mahasiswa/{mahasiswa}/khs', [KhsController::class, 'untukMahasiswa'])->name('khs.mahasiswa');
        Route::get('mahasiswa/{mahasiswa}/khs/cetak', [KhsController::class, 'cetakMahasiswa'])->name('khs.mahasiswa.cetak');
        Route::get('mahasiswa/{mahasiswa}/khs/pdf', [KhsController::class, 'pdfMahasiswa'])->name('khs.mahasiswa.pdf');
        Route::get('mahasiswa/{mahasiswa}/transkrip', [TranskripController::class, 'untukMahasiswa'])->name('transkrip.mahasiswa');
        Route::get('mahasiswa/{mahasiswa}/transkrip/cetak', [TranskripController::class, 'cetakMahasiswa'])->name('transkrip.mahasiswa.cetak');
        Route::get('mahasiswa/{mahasiswa}/transkrip/pdf', [TranskripController::class, 'pdfMahasiswa'])->name('transkrip.mahasiswa.pdf');
    });

    /*
    |--------------------------------------------------------------------------
    | Pengaturan batas nilai
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_akademik')->group(function () {
        Route::get('pengaturan-nilai', [BatasNilaiController::class, 'index'])->name('pengaturan-nilai.index');
        Route::put('pengaturan-nilai', [BatasNilaiController::class, 'update'])->name('pengaturan-nilai.update');
    });
});
