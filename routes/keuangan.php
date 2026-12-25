<?php

use App\Http\Controllers\AkunKeuanganController;
use App\Http\Controllers\BeasiswaController;
use App\Http\Controllers\JenisTagihanController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\KuitansiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NeracaSaldoController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\QrisPembayaranController;
use App\Http\Controllers\QrisPengaturanController;
use App\Http\Controllers\RekapPenerimaanController;
use App\Http\Controllers\TagihanController;
use App\Http\Controllers\TagihanSayaController;
use App\Http\Controllers\TarifTagihanController;
use App\Http\Controllers\TunggakanController;
use App\Http\Controllers\UnggahanController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('keuangan')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Jenis tagihan dan tarif
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_keuangan|operator_prodi')->group(function () {
        Route::get('jenis-tagihan', [JenisTagihanController::class, 'index'])->name('keuangan.jenis-tagihan.index');
        Route::get('tarif', [TarifTagihanController::class, 'index'])->name('keuangan.tarif.index');
        Route::get('beasiswa', [BeasiswaController::class, 'index'])->name('keuangan.beasiswa.index');
    });

    Route::middleware('role:super_admin|admin_keuangan')->group(function () {
        Route::get('jenis-tagihan/create', [JenisTagihanController::class, 'create'])->name('keuangan.jenis-tagihan.create');
        Route::post('jenis-tagihan', [JenisTagihanController::class, 'store'])->name('keuangan.jenis-tagihan.store');
        Route::get('jenis-tagihan/{jenis_tagihan}/edit', [JenisTagihanController::class, 'edit'])->name('keuangan.jenis-tagihan.edit');
        Route::put('jenis-tagihan/{jenis_tagihan}', [JenisTagihanController::class, 'update'])->name('keuangan.jenis-tagihan.update');
        Route::delete('jenis-tagihan/{jenis_tagihan}', [JenisTagihanController::class, 'destroy'])->name('keuangan.jenis-tagihan.destroy');

        Route::get('tarif/create', [TarifTagihanController::class, 'create'])->name('keuangan.tarif.create');
        Route::post('tarif', [TarifTagihanController::class, 'store'])->name('keuangan.tarif.store');
        Route::get('tarif/{tarif}/edit', [TarifTagihanController::class, 'edit'])->name('keuangan.tarif.edit');
        Route::put('tarif/{tarif}', [TarifTagihanController::class, 'update'])->name('keuangan.tarif.update');
        Route::delete('tarif/{tarif}', [TarifTagihanController::class, 'destroy'])->name('keuangan.tarif.destroy');

        Route::get('beasiswa/create', [BeasiswaController::class, 'create'])->name('keuangan.beasiswa.create');
        Route::post('beasiswa', [BeasiswaController::class, 'store'])->name('keuangan.beasiswa.store');
        Route::get('beasiswa/{beasiswa}/edit', [BeasiswaController::class, 'edit'])->name('keuangan.beasiswa.edit');
        Route::put('beasiswa/{beasiswa}', [BeasiswaController::class, 'update'])->name('keuangan.beasiswa.update');
        Route::delete('beasiswa/{beasiswa}', [BeasiswaController::class, 'destroy'])->name('keuangan.beasiswa.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Tagihan (admin keuangan dan operator prodi)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_keuangan|operator_prodi')->group(function () {
        Route::get('tagihan', [TagihanController::class, 'index'])->name('keuangan.tagihan.index');
        Route::get('pembayaran', [PembayaranController::class, 'index'])->name('keuangan.pembayaran.index');
        Route::get('pembayaran-qris', [PembayaranController::class, 'qris'])->name('keuangan.pembayaran.qris');
        Route::get('kuitansi', [KuitansiController::class, 'index'])->name('keuangan.kuitansi.index');
        Route::get('tunggakan', [TunggakanController::class, 'index'])->name('keuangan.tunggakan.index');
        Route::get('laporan', [LaporanController::class, 'index'])->name('keuangan.laporan.index');
        Route::get('laporan/cetak', [LaporanController::class, 'cetak'])->name('keuangan.laporan.cetak');
        Route::get('laporan/pdf', [LaporanController::class, 'pdf'])->name('keuangan.laporan.pdf');
        Route::get('laporan/csv', [LaporanController::class, 'eksporCsv'])->name('keuangan.laporan.csv');
        Route::get('laporan/pembayaran-csv', [LaporanController::class, 'eksporPembayaranCsv'])->name('keuangan.laporan.pembayaran-csv');
        Route::get('laporan/tunggakan-csv', [LaporanController::class, 'eksporTunggakanCsv'])->name('keuangan.laporan.tunggakan-csv');
        Route::get('laporan/xlsx', [LaporanController::class, 'eksporXlsx'])->name('keuangan.laporan.xlsx');
        Route::get('laporan/pembayaran-xlsx', [LaporanController::class, 'eksporXlsx'])->name('keuangan.laporan.pembayaran-xlsx');
        Route::get('laporan/tunggakan-xlsx', [LaporanController::class, 'eksporTunggakanXlsx'])->name('keuangan.laporan.tunggakan-xlsx');
    });

    Route::middleware('role:super_admin|admin_keuangan')->group(function () {
        Route::get('qris/pengaturan', [QrisPengaturanController::class, 'edit'])->name('keuangan.qris.pengaturan');
        Route::put('qris/pengaturan', [QrisPengaturanController::class, 'update'])->name('keuangan.qris.update');

        Route::get('jurnal', [JurnalController::class, 'index'])->name('keuangan.jurnal.index');
        Route::get('jurnal/cetak', [JurnalController::class, 'cetak'])->name('keuangan.jurnal.cetak');
        Route::get('jurnal/pdf', [JurnalController::class, 'pdf'])->name('keuangan.jurnal.pdf');
        Route::get('jurnal/{jurnal}', [JurnalController::class, 'show'])->whereNumber('jurnal')->name('keuangan.jurnal.show');

        Route::get('akun', [AkunKeuanganController::class, 'index'])->name('keuangan.akun.index');
        Route::post('akun', [AkunKeuanganController::class, 'store'])->name('keuangan.akun.store');
        Route::put('akun/{akun}', [AkunKeuanganController::class, 'update'])->whereNumber('akun')->name('keuangan.akun.update');

        Route::get('neraca-saldo', [NeracaSaldoController::class, 'index'])->name('keuangan.neraca.index');
        Route::get('neraca-saldo/cetak', [NeracaSaldoController::class, 'cetak'])->name('keuangan.neraca.cetak');
        Route::get('neraca-saldo/pdf', [NeracaSaldoController::class, 'pdf'])->name('keuangan.neraca.pdf');

        Route::get('rekap-penerimaan', [RekapPenerimaanController::class, 'index'])->name('keuangan.rekap.index');
        Route::get('rekap-penerimaan/cetak', [RekapPenerimaanController::class, 'cetak'])->name('keuangan.rekap.cetak');
        Route::get('rekap-penerimaan/pdf', [RekapPenerimaanController::class, 'pdf'])->name('keuangan.rekap.pdf');
        Route::get('rekap-penerimaan/csv', [RekapPenerimaanController::class, 'csv'])->name('keuangan.rekap.csv');
        Route::get('rekap-penerimaan/xlsx', [RekapPenerimaanController::class, 'xlsx'])->name('keuangan.rekap.xlsx');

        Route::get('tagihan/generate', [TagihanController::class, 'generateForm'])->name('keuangan.tagihan.generate.create');
        Route::post('tagihan/generate', [TagihanController::class, 'generate'])->name('keuangan.tagihan.generate');

        Route::post('tagihan/{tagihan}/hitung-ulang', [TagihanController::class, 'hitungUlang'])->whereNumber('tagihan')->name('keuangan.tagihan.hitung-ulang');
        Route::post('tagihan/{tagihan}/recalculate', [TagihanController::class, 'hitungUlang'])->whereNumber('tagihan')->name('keuangan.tagihan.recalculate');
        Route::post('tagihan/{tagihan}/recalc', [TagihanController::class, 'hitungUlang'])->whereNumber('tagihan')->name('keuangan.tagihan.recalc');

        Route::put('tagihan/{tagihan}/nominal', [TagihanController::class, 'updateNominal'])->whereNumber('tagihan')->name('keuangan.tagihan.update-nominal');
        Route::put('tagihan/{tagihan}/nominal', [TagihanController::class, 'updateNominal'])->whereNumber('tagihan')->name('keuangan.tagihan.nominal.update');
        Route::put('tagihan/{tagihan}', [TagihanController::class, 'updateNominal'])->whereNumber('tagihan')->name('keuangan.tagihan.update');
        Route::put('tagihan/{tagihan}/update-nominal', [TagihanController::class, 'updateNominal'])->whereNumber('tagihan')->name('keuangan.tagihan.update-nominal');

        Route::post('tagihan/hitung-ulang-nol', [TagihanController::class, 'hitungUlangNol'])->name('keuangan.tagihan.hitung-ulang-nol');
        Route::post('tagihan/hitung-ulang-semua', [TagihanController::class, 'hitungUlangNol'])->name('keuangan.tagihan.hitung-ulang-semua');
        Route::post('tagihan/recalculate-zero', [TagihanController::class, 'hitungUlangNol'])->name('keuangan.tagihan.recalculate-zero');
        Route::post('tagihan/recalc-zero', [TagihanController::class, 'hitungUlangNol'])->name('keuangan.tagihan.recalc-zero');
        Route::post('tagihan/{tagihan}/pembayaran', [PembayaranController::class, 'store'])->name('keuangan.pembayaran.store');
        Route::post('pembayaran/{pembayaran}/verifikasi', [PembayaranController::class, 'verifikasi'])->name('keuangan.pembayaran.verifikasi');
        Route::post('pembayaran/{pembayaran}/tolak', [PembayaranController::class, 'tolak'])->name('keuangan.pembayaran.tolak');
        Route::post('pembayaran/{pembayaran}/batalkan', [PembayaranController::class, 'batalkan'])->name('keuangan.pembayaran.batalkan');
        Route::post('tunggakan/{mahasiswa}/override', [TunggakanController::class, 'override'])->name('keuangan.tunggakan.override');
        Route::delete('tunggakan/{mahasiswa}/override', [TunggakanController::class, 'hapusOverride'])->name('keuangan.tunggakan.override.hapus');
    });

    /*
    |--------------------------------------------------------------------------
    | Detail tagihan dan kuitansi: akses diatur policy (pemilik, prodi, admin)
    |--------------------------------------------------------------------------
    */
    Route::get('tagihan/{tagihan}', [TagihanController::class, 'show'])
        ->whereNumber('tagihan')->name('keuangan.tagihan.show');
    Route::get('tagihan/{tagihan}/cetak', [TagihanController::class, 'cetak'])
        ->whereNumber('tagihan')->name('keuangan.tagihan.cetak');
    Route::get('tagihan/{tagihan}/pdf', [TagihanController::class, 'pdf'])
        ->whereNumber('tagihan')->name('keuangan.tagihan.pdf');
    Route::get('pembayaran/{pembayaran}/bukti', [UnggahanController::class, 'buktiPembayaran'])->whereNumber('pembayaran')->name('keuangan.pembayaran.bukti');
    Route::get('kuitansi/{kuitansi}', [KuitansiController::class, 'show'])->name('keuangan.kuitansi.show');
    Route::get('kuitansi/{kuitansi}/cetak', [KuitansiController::class, 'cetak'])->name('keuangan.kuitansi.cetak');
    Route::get('kuitansi/{kuitansi}/pdf', [KuitansiController::class, 'pdf'])->name('keuangan.kuitansi.pdf');

    /*
    |--------------------------------------------------------------------------
    | Mahasiswa: tagihan dan kuitansi milik sendiri
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('tagihan-saya', [TagihanSayaController::class, 'index'])->name('keuangan.tagihan-saya.index');
        Route::post('tagihan/{tagihan}/bayar-qris', [QrisPembayaranController::class, 'mulai'])->whereNumber('tagihan')->name('keuangan.qris.mulai');
        Route::get('qris/{pembayaran}', [QrisPembayaranController::class, 'show'])->whereNumber('pembayaran')->name('keuangan.qris.show');
        Route::post('qris/{pembayaran}/bukti', [QrisPembayaranController::class, 'unggahBukti'])->whereNumber('pembayaran')->name('keuangan.qris.bukti');
        Route::get('kuitansi-saya', [KuitansiController::class, 'index'])->name('keuangan.kuitansi-saya.index');
    });
});
