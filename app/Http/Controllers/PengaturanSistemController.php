<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengaturanSistemRequest;
use App\Models\PengaturanSistem;
use App\Models\TahunAkademik;
use App\Services\Feeder\FeederSyncService;
use App\Services\GoogleDriveService;
use App\Services\QrisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PengaturanSistemController extends Controller
{
    public function edit(): View
    {
        $pengaturan = PengaturanSistem::aktif();
        $this->authorize('view', $pengaturan);

        return view('pengaturan.sistem', [
            'pengaturan' => $pengaturan,
            'daftarTahun' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
            'tahunAktifId' => TahunAkademik::aktif()->value('id'),
            'jenis' => config('sistem.jenis', []),
            'pilihanTema' => PengaturanSistem::pilihanTema(),
            'temaAktif' => PengaturanSistem::temaAktif($pengaturan)['kunci'],
            'pilihanTemplatSurat' => PengaturanSistem::pilihanTemplatSurat(),
            'pilihanTemplatKeuangan' => PengaturanSistem::pilihanTemplatKeuangan(),
            'pilihanAksenDokumen' => PengaturanSistem::pilihanAksenDokumen(),
            'dokumenConfig' => $pengaturan->dokumenConfig(),
            'qris' => $pengaturan->qrisConfig(),
            'qrisAction' => route('pengaturan-sistem.update'),
            'qrisDalamPengaturan' => true,
        ]);
    }

    public function update(PengaturanSistemRequest $request): RedirectResponse
    {
        $pengaturan = PengaturanSistem::aktif();
        $this->authorize('update', $pengaturan);

        $data = $request->safe()->except(['logo', 'hapus_logo', 'hapus_google_drive', 'hapus_feeder_password', 'qris_gambar', 'hapus_qris_gambar']);

        if ($request->boolean('hapus_google_drive')) {
            $data['google_drive_kredensial'] = null;
            $data['google_drive_shared_drive_id'] = null;
        } elseif (trim((string) ($data['google_drive_kredensial'] ?? '')) === '') {
            unset($data['google_drive_kredensial']);
        }

        if ($request->boolean('hapus_feeder_password')) {
            $data['feeder_password'] = null;
        } elseif (array_key_exists('feeder_password', $data) && trim((string) $data['feeder_password']) === '') {
            unset($data['feeder_password']);
        }

        $data['feeder_aktif'] = $request->boolean('feeder_aktif');
        $data['dokumen_tampilkan_logo'] = $request->boolean('dokumen_tampilkan_logo');

        if (array_key_exists('dokumen_footer', $data) && trim((string) $data['dokumen_footer']) === '') {
            $data['dokumen_footer'] = null;
        }

        if (array_key_exists('dokumen_warna_aksen', $data) && trim((string) $data['dokumen_warna_aksen']) === '') {
            $data['dokumen_warna_aksen'] = (string) config('dokumen.default_aksen', 'hijau_hutan');
        }

        if (empty($data['templat_surat'])) {
            $data['templat_surat'] = 'klasik_resmi';
        }

        if (empty($data['templat_keuangan'])) {
            $data['templat_keuangan'] = 'klasik_kotak';
        }

        foreach (['pertemuan_per_semester', 'cuti_melahirkan_maks_hari', 'kehadiran_minimal'] as $kolom) {
            if (array_key_exists($kolom, $data) && $data[$kolom] === null) {
                unset($data[$kolom]);
            }
        }

        if (array_key_exists('tema_aksen', $data) && trim((string) $data['tema_aksen']) === '') {
            unset($data['tema_aksen']);
        }

        if ($request->boolean('hapus_logo') && $pengaturan->logo) {
            Storage::disk('unggahan')->delete($pengaturan->logo);
            $data['logo'] = null;
        }

        if ($request->hasFile('logo')) {
            if ($pengaturan->logo) {
                Storage::disk('unggahan')->delete($pengaturan->logo);
            }
            $data['logo'] = $request->file('logo')->store('sistem', 'unggahan');
        }

        foreach (['nama_perpustakaan', 'nama_kepala_pustakawan'] as $kolomPerpus) {
            if (! \Illuminate\Support\Facades\Schema::hasColumn($pengaturan->getTable(), $kolomPerpus)) {
                unset($data[$kolomPerpus]);
            } elseif (array_key_exists($kolomPerpus, $data) && trim((string) $data[$kolomPerpus]) === '') {
                $data[$kolomPerpus] = null;
            }
        }

        $pengaturan->update($data);

        if ($request->hasAny(['qris_nama_merchant', 'qris_nmid', 'qris_catatan', 'qris_aktif', 'qris_batas_jam', 'qris_gambar', 'hapus_qris_gambar'])) {
            $qris = app(QrisService::class);
            $dataQris = $request->safe()->only(['qris_nama_merchant', 'qris_nmid', 'qris_catatan', 'qris_batas_jam']);
            $dataQris['qris_aktif'] = $request->boolean('qris_aktif');
            $dataQris['qris_batas_jam'] = max(1, (int) ($dataQris['qris_batas_jam'] ?? $pengaturan->qrisConfig()['batas_jam']));
            $qris->simpanPengaturan($pengaturan, $dataQris, $request->file('qris_gambar'), $request->boolean('hapus_qris_gambar'));
        }

        if (! empty($data['tahun_akademik_id'])) {
            TahunAkademik::whereKeyNot($data['tahun_akademik_id'])->update(['is_aktif' => false]);
            TahunAkademik::whereKey($data['tahun_akademik_id'])->update(['is_aktif' => true]);
        }

        return redirect()->route('pengaturan-sistem.edit')->with('sukses', 'Pengaturan sistem disimpan.');
    }

    public function tesGoogleDrive(GoogleDriveService $drive): RedirectResponse|JsonResponse
    {
        $this->authorize('update', PengaturanSistem::aktif());

        $hasil = $drive->tesKoneksi();

        if (request()->expectsJson()) {
            return response()->json($hasil, $hasil['ok'] ? 200 : 422);
        }

        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }

    public function tesFeeder(FeederSyncService $feeder): RedirectResponse|JsonResponse
    {
        $this->authorize('update', PengaturanSistem::aktif());

        $hasil = $feeder->tesKoneksi();

        if (request()->expectsJson()) {
            return response()->json($hasil, $hasil['ok'] ? 200 : 422);
        }

        return back()->with($hasil['ok'] ? 'sukses' : 'gagal', $hasil['pesan']);
    }

    public function sinkronGoogleDrive(GoogleDriveService $drive): RedirectResponse|JsonResponse
    {
        $this->authorize('update', PengaturanSistem::aktif());

        $hasil = $drive->unggahDokumenLama();

        if (request()->expectsJson()) {
            return response()->json($hasil);
        }

        return back()->with($hasil['berhasil'] > 0 || $hasil['gagal'] === 0 ? 'sukses' : 'gagal', $hasil['pesan']);
    }
}
