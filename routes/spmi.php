<?php

use App\Http\Controllers\AkreditasiInstitusiController;
use App\Http\Controllers\AkreditasiPersiapanController;
use App\Http\Controllers\AkreditasiProdiController;
use App\Http\Controllers\AmiAuditorController;
use App\Http\Controllers\AmiChecklistController;
use App\Http\Controllers\AmiController;
use App\Http\Controllers\AmiInstrumenController;
use App\Http\Controllers\AmiLaporanController;
use App\Http\Controllers\AmiPeriodeController;
use App\Http\Controllers\AmiTemuanController;
use App\Http\Controllers\AmiTugasController;
use App\Http\Controllers\MasterMutuController;
use App\Http\Controllers\RtmController;
use App\Http\Controllers\SpmiController;
use App\Http\Controllers\SpmiDokumenController;
use App\Http\Controllers\SpmiEksporRingkasController;
use App\Http\Controllers\SpmiImporEksporController;
use App\Http\Controllers\SpmiLaporanController;
use App\Http\Controllers\SpmiSiklusController;
use App\Http\Controllers\SpmiStandarController;
use App\Http\Controllers\SpmiTemplatController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Informasi Mutu (dosen, mahasiswa, dan semua pengguna login)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('informasi-mutu', [SpmiController::class, 'informasi'])->name('mutu.informasi');
});

/*
|--------------------------------------------------------------------------
| SPMI: dasbor, standar, dokumen, siklus PPEPP, dan laporan
| Akses baca: staf internal. Ubah: super admin dan admin SPMI.
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('spmi', [SpmiController::class, 'index'])->name('spmi.index');
    Route::post('spmi/unggah', [SpmiController::class, 'unggah'])->name('spmi.unggah');
    Route::post('spmi/sinkron-drive', [SpmiController::class, 'sinkronDrive'])->name('spmi.sinkron-drive');

    Route::get('spmi/standar', [SpmiStandarController::class, 'index'])->name('spmi.standar.index');
    Route::get('spmi/standar/create', [SpmiStandarController::class, 'create'])->name('spmi.standar.create');
    Route::post('spmi/standar', [SpmiStandarController::class, 'store'])->name('spmi.standar.store');
    Route::get('spmi/standar/{standar}/edit', [SpmiStandarController::class, 'edit'])->name('spmi.standar.edit');
    Route::put('spmi/standar/{standar}', [SpmiStandarController::class, 'update'])->name('spmi.standar.update');
    Route::delete('spmi/standar/{standar}', [SpmiStandarController::class, 'destroy'])->name('spmi.standar.destroy');
    Route::post('spmi/standar/{standar}/indikator', [SpmiStandarController::class, 'indikatorStore'])->name('spmi.standar.indikator.store');
    Route::delete('spmi/standar/{standar}/indikator/{indikator}', [SpmiStandarController::class, 'indikatorDestroy'])->name('spmi.standar.indikator.destroy');

    Route::get('spmi/dokumen', [SpmiDokumenController::class, 'index'])->name('spmi.dokumen.index');
    Route::get('spmi/dokumen/create', [SpmiDokumenController::class, 'create'])->name('spmi.dokumen.create');
    Route::post('spmi/dokumen', [SpmiDokumenController::class, 'store'])->name('spmi.dokumen.store');
    Route::get('spmi/dokumen/{dokumen}/edit', [SpmiDokumenController::class, 'edit'])->name('spmi.dokumen.edit');
    Route::put('spmi/dokumen/{dokumen}', [SpmiDokumenController::class, 'update'])->name('spmi.dokumen.update');
    Route::delete('spmi/dokumen/{dokumen}', [SpmiDokumenController::class, 'destroy'])->name('spmi.dokumen.destroy');
    Route::get('spmi/dokumen/{dokumen}/unduh', [SpmiDokumenController::class, 'unduh'])->name('spmi.dokumen.unduh');

    Route::get('spmi/siklus', [SpmiSiklusController::class, 'index'])->name('spmi.siklus.index');
    Route::get('spmi/siklus/create', [SpmiSiklusController::class, 'create'])->name('spmi.siklus.create');
    Route::post('spmi/siklus', [SpmiSiklusController::class, 'store'])->name('spmi.siklus.store');
    Route::get('spmi/siklus/{siklus}', [SpmiSiklusController::class, 'show'])->name('spmi.siklus.show');
    Route::get('spmi/siklus/{siklus}/edit', [SpmiSiklusController::class, 'edit'])->name('spmi.siklus.edit');
    Route::put('spmi/siklus/{siklus}', [SpmiSiklusController::class, 'update'])->name('spmi.siklus.update');
    Route::delete('spmi/siklus/{siklus}', [SpmiSiklusController::class, 'destroy'])->name('spmi.siklus.destroy');
    Route::get('spmi/siklus/{siklus}/pdf', [SpmiSiklusController::class, 'pdf'])->name('spmi.siklus.pdf');
    Route::put('spmi/siklus/{siklus}/status', [SpmiSiklusController::class, 'statusUpdate'])->name('spmi.siklus.status');
    Route::post('spmi/siklus/{siklus}/item', [SpmiSiklusController::class, 'itemStore'])->name('spmi.siklus.item.store');
    Route::put('spmi/siklus/{siklus}/item/{item}', [SpmiSiklusController::class, 'itemUpdate'])->name('spmi.siklus.item.update');
    Route::delete('spmi/siklus/{siklus}/item/{item}', [SpmiSiklusController::class, 'itemDestroy'])->name('spmi.siklus.item.destroy');
    Route::post('spmi/siklus/{siklus}/item/{item}/verifikasi', [SpmiSiklusController::class, 'itemVerifikasi'])->name('spmi.siklus.item.verifikasi');
    Route::post('spmi/siklus/{siklus}/tarik-peningkatan', [SpmiSiklusController::class, 'tarikPeningkatan'])->name('spmi.siklus.peningkatan.tarik');

    Route::get('spmi/laporan', [SpmiLaporanController::class, 'index'])->name('spmi.laporan.index');
    Route::get('spmi/laporan/capaian/pdf', [SpmiLaporanController::class, 'capaianPdf'])->name('spmi.laporan.capaian.pdf');
    Route::get('spmi/laporan/capaian/csv', [SpmiLaporanController::class, 'capaianCsv'])->name('spmi.laporan.capaian.csv');
    Route::get('spmi/laporan/capaian/xlsx', [SpmiLaporanController::class, 'capaianXlsx'])->name('spmi.laporan.capaian.xlsx');
    Route::get('spmi/laporan/temuan/pdf', [SpmiLaporanController::class, 'temuanPdf'])->name('spmi.laporan.temuan.pdf');
    Route::get('spmi/laporan/temuan/csv', [SpmiLaporanController::class, 'temuanCsv'])->name('spmi.laporan.temuan.csv');
    Route::get('spmi/laporan/temuan/xlsx', [SpmiLaporanController::class, 'temuanXlsx'])->name('spmi.laporan.temuan.xlsx');
    Route::get('spmi/laporan/akreditasi/pdf', [SpmiLaporanController::class, 'akreditasiPdf'])->name('spmi.laporan.akreditasi.pdf');
    Route::get('spmi/laporan/akreditasi/csv', [SpmiLaporanController::class, 'akreditasiCsv'])->name('spmi.laporan.akreditasi.csv');
    Route::get('spmi/laporan/akreditasi/xlsx', [SpmiLaporanController::class, 'akreditasiXlsx'])->name('spmi.laporan.akreditasi.xlsx');
});

/*
|--------------------------------------------------------------------------
| AMI: periode, auditor, jadwal, instrumen, temuan, tindakan koreksi, laporan
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('ami', [AmiController::class, 'index'])->name('ami.index');

    Route::get('ami/periode', [AmiPeriodeController::class, 'index'])->name('ami.periode.index');
    Route::get('ami/periode/create', [AmiPeriodeController::class, 'create'])->name('ami.periode.create');
    Route::post('ami/periode', [AmiPeriodeController::class, 'store'])->name('ami.periode.store');
    Route::get('ami/periode/{periode}/edit', [AmiPeriodeController::class, 'edit'])->name('ami.periode.edit');
    Route::put('ami/periode/{periode}', [AmiPeriodeController::class, 'update'])->name('ami.periode.update');
    Route::delete('ami/periode/{periode}', [AmiPeriodeController::class, 'destroy'])->name('ami.periode.destroy');

    Route::get('ami/auditor', [AmiAuditorController::class, 'index'])->name('ami.auditor.index');
    Route::get('ami/auditor/create', [AmiAuditorController::class, 'create'])->name('ami.auditor.create');
    Route::post('ami/auditor', [AmiAuditorController::class, 'store'])->name('ami.auditor.store');
    Route::get('ami/auditor/{auditor}/edit', [AmiAuditorController::class, 'edit'])->name('ami.auditor.edit');
    Route::put('ami/auditor/{auditor}', [AmiAuditorController::class, 'update'])->name('ami.auditor.update');
    Route::delete('ami/auditor/{auditor}', [AmiAuditorController::class, 'destroy'])->name('ami.auditor.destroy');

    Route::get('ami/tugas', [AmiTugasController::class, 'index'])->name('ami.tugas.index');
    Route::get('ami/tugas/create', [AmiTugasController::class, 'create'])->name('ami.tugas.create');
    Route::post('ami/tugas', [AmiTugasController::class, 'store'])->name('ami.tugas.store');
    Route::get('ami/tugas/{tugas}/edit', [AmiTugasController::class, 'edit'])->name('ami.tugas.edit');
    Route::put('ami/tugas/{tugas}', [AmiTugasController::class, 'update'])->name('ami.tugas.update');
    Route::delete('ami/tugas/{tugas}', [AmiTugasController::class, 'destroy'])->name('ami.tugas.destroy');

    Route::get('ami/instrumen', [AmiInstrumenController::class, 'index'])->name('ami.instrumen.index');
    Route::get('ami/instrumen/create', [AmiInstrumenController::class, 'create'])->name('ami.instrumen.create');
    Route::post('ami/instrumen', [AmiInstrumenController::class, 'store'])->name('ami.instrumen.store');
    Route::get('ami/instrumen/{instrumen}/edit', [AmiInstrumenController::class, 'edit'])->name('ami.instrumen.edit');
    Route::put('ami/instrumen/{instrumen}', [AmiInstrumenController::class, 'update'])->name('ami.instrumen.update');
    Route::delete('ami/instrumen/{instrumen}', [AmiInstrumenController::class, 'destroy'])->name('ami.instrumen.destroy');

    Route::get('ami/temuan', [AmiTemuanController::class, 'index'])->name('ami.temuan.index');
    Route::get('ami/temuan/create', [AmiTemuanController::class, 'create'])->name('ami.temuan.create');
    Route::post('ami/temuan', [AmiTemuanController::class, 'store'])->name('ami.temuan.store');
    Route::get('ami/temuan/{temuan}', [AmiTemuanController::class, 'show'])->name('ami.temuan.show');
    Route::get('ami/temuan/{temuan}/edit', [AmiTemuanController::class, 'edit'])->name('ami.temuan.edit');
    Route::put('ami/temuan/{temuan}', [AmiTemuanController::class, 'update'])->name('ami.temuan.update');
    Route::delete('ami/temuan/{temuan}', [AmiTemuanController::class, 'destroy'])->name('ami.temuan.destroy');
    Route::post('ami/temuan/{temuan}/tindakan', [AmiTemuanController::class, 'tindakanStore'])->name('ami.temuan.tindakan.store');
    Route::post('ami/temuan/{temuan}/tindakan/{tindakan}/verifikasi', [AmiTemuanController::class, 'tindakanVerifikasi'])->name('ami.temuan.tindakan.verifikasi');

    Route::get('ami/laporan', [AmiLaporanController::class, 'index'])->name('ami.laporan.index');
    Route::get('ami/laporan/pdf', [AmiLaporanController::class, 'pdf'])->name('ami.laporan.pdf');
    Route::get('ami/laporan/csv', [AmiLaporanController::class, 'csv'])->name('ami.laporan.csv');
    Route::get('ami/laporan/xlsx', [AmiLaporanController::class, 'xlsx'])->name('ami.laporan.xlsx');
});

/*
|--------------------------------------------------------------------------
| Rapat Tinjauan Manajemen (RTM)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('rtm', [RtmController::class, 'index'])->name('rtm.index');
    Route::get('rtm/csv', [RtmController::class, 'csv'])->name('rtm.csv');
    Route::get('rtm/create', [RtmController::class, 'create'])->name('rtm.create');
    Route::post('rtm', [RtmController::class, 'store'])->name('rtm.store');
    Route::get('rtm/{rtm}', [RtmController::class, 'show'])->name('rtm.show');
    Route::get('rtm/{rtm}/edit', [RtmController::class, 'edit'])->name('rtm.edit');
    Route::put('rtm/{rtm}', [RtmController::class, 'update'])->name('rtm.update');
    Route::delete('rtm/{rtm}', [RtmController::class, 'destroy'])->name('rtm.destroy');
    Route::get('rtm/{rtm}/pdf', [RtmController::class, 'pdf'])->name('rtm.pdf');
    Route::post('rtm/{rtm}/tindak-lanjut', [RtmController::class, 'tindakLanjutStore'])->name('rtm.tindak-lanjut.store');
    Route::put('rtm/{rtm}/tindak-lanjut/{tindakLanjut}', [RtmController::class, 'tindakLanjutUpdate'])->name('rtm.tindak-lanjut.update');
    Route::delete('rtm/{rtm}/tindak-lanjut/{tindakLanjut}', [RtmController::class, 'tindakLanjutDestroy'])->name('rtm.tindak-lanjut.destroy');
});

/*
|--------------------------------------------------------------------------
| Akreditasi: riwayat prodi/institusi, persiapan reakreditasi, borang, butir
| Semua pengguna login boleh melihat. Ubah: super admin, admin PMB, admin SPMI.
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('akreditasi', [AkreditasiProdiController::class, 'index'])->name('akreditasi.index');
    Route::get('akreditasi/prodi', [AkreditasiProdiController::class, 'daftarProdi'])->name('akreditasi.prodi.index');
    Route::get('akreditasi/prodi/create', [AkreditasiProdiController::class, 'create'])->name('akreditasi.prodi.create');
    Route::post('akreditasi/prodi', [AkreditasiProdiController::class, 'store'])->name('akreditasi.prodi.store');
    Route::get('akreditasi/prodi/{akreditasi}/edit', [AkreditasiProdiController::class, 'edit'])->name('akreditasi.prodi.edit');
    Route::put('akreditasi/prodi/{akreditasi}', [AkreditasiProdiController::class, 'update'])->name('akreditasi.prodi.update');
    Route::delete('akreditasi/prodi/{akreditasi}', [AkreditasiProdiController::class, 'destroy'])->name('akreditasi.prodi.destroy');
    Route::get('akreditasi/prodi/{prodi}', [AkreditasiProdiController::class, 'show'])->name('akreditasi.prodi.show');

    Route::get('akreditasi/institusi', [AkreditasiInstitusiController::class, 'edit'])->name('akreditasi.institusi.edit');
    Route::put('akreditasi/institusi', [AkreditasiInstitusiController::class, 'update'])->name('akreditasi.institusi.update');
    Route::get('akreditasi/institusi/tambah', [AkreditasiInstitusiController::class, 'create'])->name('akreditasi.institusi.create');
    Route::post('akreditasi/institusi', [AkreditasiInstitusiController::class, 'store'])->name('akreditasi.institusi.store');
    Route::get('akreditasi/institusi/persiapan', [AkreditasiInstitusiController::class, 'persiapan'])->name('akreditasi.institusi.persiapan');
    Route::get('akreditasi/institusi/{akreditasi}/edit', [AkreditasiInstitusiController::class, 'editItem'])->name('akreditasi.institusi.item.edit');
    Route::put('akreditasi/institusi/{akreditasi}', [AkreditasiInstitusiController::class, 'updateItem'])->name('akreditasi.institusi.item.update');
    Route::delete('akreditasi/institusi/{akreditasi}', [AkreditasiInstitusiController::class, 'destroy'])->name('akreditasi.institusi.destroy');

    Route::post('akreditasi/borang', [AkreditasiPersiapanController::class, 'borangStore'])->name('akreditasi.borang.store');
    Route::put('akreditasi/borang/{borang}', [AkreditasiPersiapanController::class, 'borangUpdate'])->name('akreditasi.borang.update');
    Route::delete('akreditasi/borang/{borang}', [AkreditasiPersiapanController::class, 'borangDestroy'])->name('akreditasi.borang.destroy');
    Route::post('akreditasi/butir', [AkreditasiPersiapanController::class, 'butirStore'])->name('akreditasi.butir.store');
    Route::put('akreditasi/butir/{butir}', [AkreditasiPersiapanController::class, 'butirUpdate'])->name('akreditasi.butir.update');
    Route::delete('akreditasi/butir/{butir}', [AkreditasiPersiapanController::class, 'butirDestroy'])->name('akreditasi.butir.destroy');
});

/*
|--------------------------------------------------------------------------
| SPMI & AMI fleksibel: master data acuan, templat, checklist builder,
| impor/ekspor, dan ekspor ringkas. Baca: staf mutu. Ubah: admin SPMI.
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('spmi/master', [MasterMutuController::class, 'index'])->name('spmi.master.index');
    Route::get('spmi/master/create', [MasterMutuController::class, 'create'])->name('spmi.master.create');
    Route::post('spmi/master', [MasterMutuController::class, 'store'])->name('spmi.master.store');
    Route::get('spmi/master/{master}/edit', [MasterMutuController::class, 'edit'])->name('spmi.master.edit');
    Route::put('spmi/master/{master}', [MasterMutuController::class, 'update'])->name('spmi.master.update');
    Route::delete('spmi/master/{master}', [MasterMutuController::class, 'destroy'])->name('spmi.master.destroy');

    Route::get('spmi/templat', [SpmiTemplatController::class, 'index'])->name('spmi.templat.index');
    Route::get('spmi/templat/create', [SpmiTemplatController::class, 'create'])->name('spmi.templat.create');
    Route::post('spmi/templat', [SpmiTemplatController::class, 'store'])->name('spmi.templat.store');
    Route::post('spmi/templat/simpan-standar', [SpmiTemplatController::class, 'simpanStandar'])->name('spmi.templat.simpan-standar');
    Route::post('spmi/templat/simpan-checklist', [SpmiTemplatController::class, 'simpanChecklist'])->name('spmi.templat.simpan-checklist');
    Route::post('spmi/templat/{templat}/muat', [SpmiTemplatController::class, 'muat'])->name('spmi.templat.muat');
    Route::delete('spmi/templat/{templat}', [SpmiTemplatController::class, 'destroy'])->name('spmi.templat.destroy');

    Route::get('ami/checklist', [AmiChecklistController::class, 'index'])->name('ami.checklist.index');
    Route::get('ami/checklist/create', [AmiChecklistController::class, 'create'])->name('ami.checklist.create');
    Route::post('ami/checklist', [AmiChecklistController::class, 'store'])->name('ami.checklist.store');
    Route::post('ami/checklist/salin', [AmiChecklistController::class, 'salin'])->name('ami.checklist.salin');
    Route::post('ami/checklist/dari-templat', [AmiChecklistController::class, 'dariTemplat'])->name('ami.checklist.dari-templat');
    Route::get('ami/checklist/{butir}/edit', [AmiChecklistController::class, 'edit'])->name('ami.checklist.edit');
    Route::put('ami/checklist/{butir}', [AmiChecklistController::class, 'update'])->name('ami.checklist.update');
    Route::delete('ami/checklist/{butir}', [AmiChecklistController::class, 'destroy'])->name('ami.checklist.destroy');

    Route::get('spmi/impor', [SpmiImporEksporController::class, 'index'])->name('spmi.impor.index');
    Route::get('spmi/ekspor/{jenis}/{format}', [SpmiImporEksporController::class, 'ekspor'])->name('spmi.ekspor');
    Route::get('spmi/impor/templat/{jenis}/{format}', [SpmiImporEksporController::class, 'templat'])->name('spmi.impor.templat');
    Route::post('spmi/impor/{jenis}', [SpmiImporEksporController::class, 'impor'])->name('spmi.impor.proses');

    Route::get('spmi/ekspor-ringkas/csv', [SpmiEksporRingkasController::class, 'csv'])->name('spmi.ekspor-ringkas.csv');
    Route::get('spmi/ekspor-ringkas/json', [SpmiEksporRingkasController::class, 'json'])->name('spmi.ekspor-ringkas.json');
});
