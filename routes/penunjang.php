<?php

use App\Http\Controllers\AnggotaPerpustakaanController;
use App\Http\Controllers\AsetController;
use App\Http\Controllers\BukuController;
use App\Http\Controllers\DendaPerpustakaanController;
use App\Http\Controllers\EksemplarBukuController;
use App\Http\Controllers\KatalogController;
use App\Http\Controllers\KategoriBukuController;
use App\Http\Controllers\LaporanAsetController;
use App\Http\Controllers\LaporanPerpustakaanController;
use App\Http\Controllers\MutasiAsetController;
use App\Http\Controllers\NotifikasiPerpustakaanController;
use App\Http\Controllers\PeminjamanController;
use App\Http\Controllers\PengaturanPerpustakaanController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\PengumumanKelolaController;
use App\Http\Controllers\ReservasiPerpustakaanController;
use App\Http\Controllers\SuratController;
use App\Http\Controllers\SuratMahasiswaController;
use App\Http\Controllers\SuratTemplateController;
use App\Http\Controllers\SuratVerifikasiController;
use Illuminate\Support\Facades\Route;

Route::get('verifikasi-surat/{token}', [SuratVerifikasiController::class, 'show'])->name('surat.verifikasi');
Route::get('surat/verifikasi/{token}', [SuratVerifikasiController::class, 'show'])->name('surat.verifikasi.alias');

/*
|--------------------------------------------------------------------------
| OPAC publik perpustakaan (tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('opac', [KatalogController::class, 'opacIndex'])->name('opac.index');
Route::get('opac/{buku}', [KatalogController::class, 'opacShow'])->whereNumber('buku')->name('opac.show');

Route::middleware('auth')->prefix('perpustakaan')->group(function () {
    /*
    |--------------------------------------------------------------------------
    | Katalog untuk semua pengguna, pinjaman & kartu sendiri untuk dosen/mahasiswa
    |--------------------------------------------------------------------------
    */
    Route::get('katalog', [KatalogController::class, 'index'])->name('perpustakaan.katalog.index');
    Route::get('katalog/{buku}', [KatalogController::class, 'show'])->whereNumber('buku')->name('perpustakaan.katalog.show');

    // Otorisasi di policy: pengelola bebas cetak, anggota hanya kartu miliknya sendiri.
    Route::get('anggota/{anggota}/kartu', [AnggotaPerpustakaanController::class, 'kartu'])
        ->whereNumber('anggota')->name('perpustakaan.anggota.kartu');

    // Otorisasi di policy: petugas bebas cetak, anggota hanya bukti miliknya sendiri.
    Route::get('peminjaman/{peminjaman}/bukti', [PeminjamanController::class, 'bukti'])
        ->whereNumber('peminjaman')->name('perpustakaan.peminjaman.bukti');

    // Notifikasi internal perpustakaan (anggota hanya miliknya, pengelola dapat memantau semua).
    Route::get('notifikasi', [NotifikasiPerpustakaanController::class, 'index'])->name('perpustakaan.notifikasi.index');
    Route::post('notifikasi/baca-semua', [NotifikasiPerpustakaanController::class, 'tandaiSemuaDibaca'])->name('perpustakaan.notifikasi.baca-semua');
    Route::post('notifikasi/{notifikasi}/baca', [NotifikasiPerpustakaanController::class, 'tandaiDibaca'])
        ->whereNumber('notifikasi')->name('perpustakaan.notifikasi.baca');

    Route::middleware('role:mahasiswa|dosen')->group(function () {
        Route::get('pinjaman-saya', [KatalogController::class, 'pinjamanSaya'])->name('perpustakaan.pinjaman-saya.index');
        Route::get('kartu-saya', [AnggotaPerpustakaanController::class, 'kartuSaya'])->name('perpustakaan.kartu-saya');
        Route::post('reservasi-saya', [ReservasiPerpustakaanController::class, 'storeSaya'])->name('perpustakaan.reservasi.store-saya');
        Route::post('reservasi-saya/{reservasi}/batal', [ReservasiPerpustakaanController::class, 'batalSaya'])
            ->whereNumber('reservasi')->name('perpustakaan.reservasi.batal-saya');
    });

    /*
    |--------------------------------------------------------------------------
    | Pengelolaan perpustakaan: super admin, admin akademik, dan pustakawan
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:super_admin|admin_akademik|pustakawan')->group(function () {
        Route::get('kategori', [KategoriBukuController::class, 'index'])->name('perpustakaan.kategori.index');
        Route::post('kategori', [KategoriBukuController::class, 'store'])->name('perpustakaan.kategori.store');
        Route::put('kategori/{kategori}', [KategoriBukuController::class, 'update'])->whereNumber('kategori')->name('perpustakaan.kategori.update');
        Route::delete('kategori/{kategori}', [KategoriBukuController::class, 'destroy'])->whereNumber('kategori')->name('perpustakaan.kategori.destroy');

        Route::get('buku/ekspor/xlsx', [BukuController::class, 'eksporXlsx'])->name('perpustakaan.buku.ekspor.xlsx');
        Route::get('buku/ekspor/csv', [BukuController::class, 'eksporCsv'])->name('perpustakaan.buku.ekspor.csv');
        Route::get('buku/templat/xlsx', [BukuController::class, 'templatXlsx'])->name('perpustakaan.buku.templat.xlsx');
        Route::get('buku/templat/csv', [BukuController::class, 'templatCsv'])->name('perpustakaan.buku.templat.csv');
        Route::get('buku/impor', [BukuController::class, 'imporForm'])->name('perpustakaan.buku.impor');
        Route::post('buku/impor', [BukuController::class, 'imporProses'])->name('perpustakaan.buku.impor.proses');

        Route::get('buku', [BukuController::class, 'index'])->name('perpustakaan.buku.index');
        Route::get('buku/create', [BukuController::class, 'create'])->name('perpustakaan.buku.create');
        Route::post('buku', [BukuController::class, 'store'])->name('perpustakaan.buku.store');
        Route::get('buku/{buku}', [BukuController::class, 'show'])->whereNumber('buku')->name('perpustakaan.buku.show');
        Route::get('buku/{buku}/edit', [BukuController::class, 'edit'])->whereNumber('buku')->name('perpustakaan.buku.edit');
        Route::put('buku/{buku}', [BukuController::class, 'update'])->whereNumber('buku')->name('perpustakaan.buku.update');
        Route::delete('buku/{buku}', [BukuController::class, 'destroy'])->whereNumber('buku')->name('perpustakaan.buku.destroy');

        Route::post('buku/{buku}/eksemplar', [EksemplarBukuController::class, 'store'])->whereNumber('buku')->name('perpustakaan.eksemplar.store');
        Route::put('eksemplar/{eksemplar}', [EksemplarBukuController::class, 'update'])->whereNumber('eksemplar')->name('perpustakaan.eksemplar.update');
        Route::delete('eksemplar/{eksemplar}', [EksemplarBukuController::class, 'destroy'])->whereNumber('eksemplar')->name('perpustakaan.eksemplar.destroy');
        Route::get('eksemplar/{eksemplar}/label', [EksemplarBukuController::class, 'label'])->whereNumber('eksemplar')->name('perpustakaan.eksemplar.label');

        Route::get('label-qr', [EksemplarBukuController::class, 'labelIndex'])->name('perpustakaan.label.index');
        Route::get('label-qr/pdf', [EksemplarBukuController::class, 'labelPdf'])->name('perpustakaan.label.pdf');

        Route::get('anggota', [AnggotaPerpustakaanController::class, 'index'])->name('perpustakaan.anggota.index');
        Route::get('anggota/create', [AnggotaPerpustakaanController::class, 'create'])->name('perpustakaan.anggota.create');
        Route::post('anggota', [AnggotaPerpustakaanController::class, 'store'])->name('perpustakaan.anggota.store');
        Route::post('anggota/cek-blokir', [AnggotaPerpustakaanController::class, 'cekBlokir'])->name('perpustakaan.anggota.cek-blokir');
        Route::post('anggota/{anggota}/buka-blokir', [AnggotaPerpustakaanController::class, 'bukaBlokir'])
            ->whereNumber('anggota')->name('perpustakaan.anggota.buka-blokir');
        Route::get('anggota/{anggota}/edit', [AnggotaPerpustakaanController::class, 'edit'])->whereNumber('anggota')->name('perpustakaan.anggota.edit');
        Route::put('anggota/{anggota}', [AnggotaPerpustakaanController::class, 'update'])->whereNumber('anggota')->name('perpustakaan.anggota.update');
        Route::post('anggota/sinkron', [AnggotaPerpustakaanController::class, 'sinkron'])->name('perpustakaan.anggota.sinkron');
        Route::delete('anggota/{anggota}', [AnggotaPerpustakaanController::class, 'destroy'])->whereNumber('anggota')->name('perpustakaan.anggota.destroy');

        Route::get('peminjaman', [PeminjamanController::class, 'index'])->name('perpustakaan.peminjaman.index');
        Route::get('peminjaman/create', [PeminjamanController::class, 'create'])->name('perpustakaan.peminjaman.create');
        Route::post('peminjaman', [PeminjamanController::class, 'store'])->name('perpustakaan.peminjaman.store');
        Route::post('peminjaman/{peminjaman}/kembalikan', [PeminjamanController::class, 'kembalikan'])
            ->whereNumber('peminjaman')->name('perpustakaan.peminjaman.kembalikan');
        Route::post('peminjaman/{peminjaman}/perpanjang', [PeminjamanController::class, 'perpanjang'])
            ->whereNumber('peminjaman')->name('perpustakaan.peminjaman.perpanjang');

        Route::get('reservasi', [ReservasiPerpustakaanController::class, 'index'])->name('perpustakaan.reservasi.index');
        Route::post('reservasi', [ReservasiPerpustakaanController::class, 'store'])->name('perpustakaan.reservasi.store');
        Route::post('reservasi/kedaluwarsa', [ReservasiPerpustakaanController::class, 'prosesKedaluwarsa'])->name('perpustakaan.reservasi.kedaluwarsa');
        Route::post('reservasi/{reservasi}/ambil', [ReservasiPerpustakaanController::class, 'ambil'])
            ->whereNumber('reservasi')->name('perpustakaan.reservasi.ambil');
        Route::post('reservasi/{reservasi}/batal', [ReservasiPerpustakaanController::class, 'batal'])
            ->whereNumber('reservasi')->name('perpustakaan.reservasi.batal');

        Route::get('denda', [DendaPerpustakaanController::class, 'index'])->name('perpustakaan.denda.index');
        Route::post('denda/{peminjaman}/bayar', [DendaPerpustakaanController::class, 'bayar'])
            ->whereNumber('peminjaman')->name('perpustakaan.denda.bayar');
        Route::post('denda/{peminjaman}/bebaskan', [DendaPerpustakaanController::class, 'bebaskan'])
            ->whereNumber('peminjaman')->name('perpustakaan.denda.bebaskan');

        Route::get('laporan', [LaporanPerpustakaanController::class, 'index'])->name('perpustakaan.laporan.index');
        Route::get('laporan/ekspor/xlsx', [LaporanPerpustakaanController::class, 'eksporXlsx'])->name('perpustakaan.laporan.ekspor.xlsx');
        Route::get('laporan/ekspor/csv', [LaporanPerpustakaanController::class, 'eksporCsv'])->name('perpustakaan.laporan.ekspor.csv');

        Route::get('pengaturan', [PengaturanPerpustakaanController::class, 'edit'])->name('perpustakaan.pengaturan.edit');
        Route::put('pengaturan', [PengaturanPerpustakaanController::class, 'update'])->name('perpustakaan.pengaturan.update');
    });
});

Route::middleware(['auth', 'role:super_admin|admin_umum'])->prefix('inventaris')->group(function () {
    Route::get('aset', [AsetController::class, 'index'])->name('inventaris.aset.index');
    Route::get('aset/create', [AsetController::class, 'create'])->name('inventaris.aset.create');
    Route::post('aset', [AsetController::class, 'store'])->name('inventaris.aset.store');
    Route::get('aset/{aset}', [AsetController::class, 'show'])->whereNumber('aset')->name('inventaris.aset.show');
    Route::get('aset/{aset}/edit', [AsetController::class, 'edit'])->whereNumber('aset')->name('inventaris.aset.edit');
    Route::put('aset/{aset}', [AsetController::class, 'update'])->whereNumber('aset')->name('inventaris.aset.update');
    Route::delete('aset/{aset}', [AsetController::class, 'destroy'])->whereNumber('aset')->name('inventaris.aset.destroy');
    Route::post('aset/{aset}/mutasi', [MutasiAsetController::class, 'store'])->whereNumber('aset')->name('inventaris.mutasi.store');

    Route::get('laporan', [LaporanAsetController::class, 'index'])->name('inventaris.laporan.index');
});

Route::middleware(['auth', 'role:super_admin|admin_umum'])->prefix('surat')->group(function () {
    Route::get('template', [SuratTemplateController::class, 'form'])->name('surat.template.form');
    Route::get('template/cetak', [SuratTemplateController::class, 'cetak'])->name('surat.template.cetak');

    Route::get('/', [SuratController::class, 'index'])->name('surat.index');
    Route::get('create', [SuratController::class, 'create'])->name('surat.create');
    Route::post('/', [SuratController::class, 'store'])->name('surat.store');
    Route::get('pengajuan', [SuratController::class, 'pengajuan'])->name('surat.pengajuan.index');
    Route::post('sinkron-drive', [SuratController::class, 'sinkronDrive'])->name('surat.sinkron-drive');
    Route::get('{surat}', [SuratController::class, 'show'])->whereNumber('surat')->name('surat.show');
    Route::get('{surat}/edit', [SuratController::class, 'edit'])->whereNumber('surat')->name('surat.edit');
    Route::put('{surat}', [SuratController::class, 'update'])->whereNumber('surat')->name('surat.update');
    Route::delete('{surat}', [SuratController::class, 'destroy'])->whereNumber('surat')->name('surat.destroy');
    Route::post('{surat}/setujui', [SuratController::class, 'setujui'])->whereNumber('surat')->name('surat.pengajuan.setujui');
    Route::post('{surat}/tolak', [SuratController::class, 'tolak'])->whereNumber('surat')->name('surat.pengajuan.tolak');
    Route::get('{surat}/cetak', [SuratController::class, 'cetak'])->whereNumber('surat')->name('surat.cetak');
    Route::get('{surat}/pdf', [SuratController::class, 'pdf'])->whereNumber('surat')->name('surat.pdf');
});

Route::middleware(['auth', 'role:mahasiswa'])->prefix('surat-saya')->name('surat-saya.')->group(function () {
    Route::get('/', [SuratMahasiswaController::class, 'index'])->name('index');
    Route::get('create', [SuratMahasiswaController::class, 'create'])->name('create');
    Route::post('/', [SuratMahasiswaController::class, 'store'])->name('store');
    Route::get('{surat}', [SuratMahasiswaController::class, 'show'])->whereNumber('surat')->name('show');
    Route::post('{surat}/batal', [SuratMahasiswaController::class, 'batal'])->whereNumber('surat')->name('batal');
    Route::get('{surat}/cetak', [SuratMahasiswaController::class, 'cetak'])->whereNumber('surat')->name('cetak');
    Route::get('{surat}/pdf', [SuratMahasiswaController::class, 'pdf'])->whereNumber('surat')->name('pdf');
});

Route::middleware('auth')->prefix('pengumuman')->group(function () {
    Route::middleware('role:super_admin|admin_umum')->group(function () {
        Route::get('kelola', [PengumumanKelolaController::class, 'index'])->name('pengumuman.kelola.index');
        Route::get('kelola/create', [PengumumanKelolaController::class, 'create'])->name('pengumuman.kelola.create');
        Route::post('kelola', [PengumumanKelolaController::class, 'store'])->name('pengumuman.kelola.store');
        Route::get('kelola/{pengumuman}/edit', [PengumumanKelolaController::class, 'edit'])->whereNumber('pengumuman')->name('pengumuman.kelola.edit');
        Route::put('kelola/{pengumuman}', [PengumumanKelolaController::class, 'update'])->whereNumber('pengumuman')->name('pengumuman.kelola.update');
        Route::delete('kelola/{pengumuman}', [PengumumanKelolaController::class, 'destroy'])->whereNumber('pengumuman')->name('pengumuman.kelola.destroy');
    });

    Route::get('/', [PengumumanController::class, 'index'])->name('pengumuman.index');
    Route::get('{pengumuman}', [PengumumanController::class, 'show'])->whereNumber('pengumuman')->name('pengumuman.show');
});
