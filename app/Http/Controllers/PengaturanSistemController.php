<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengaturanSistemRequest;
use App\Models\PengaturanPerpustakaan;
use App\Models\PengaturanSistem;
use App\Models\TahunAkademik;
use App\Services\Feeder\FeederSyncService;
use App\Services\GoogleDriveService;
use App\Services\QrisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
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
            'pilihanTemaDasbor' => PengaturanSistem::pilihanTemaDasbor(),
            'temaDasborAktif' => PengaturanSistem::temaDasborAktif($pengaturan),
            'pilihanTemplatSurat' => PengaturanSistem::pilihanTemplatSurat(),
            'pilihanTemplatKeuangan' => PengaturanSistem::pilihanTemplatKeuangan(),
            'pilihanAksenDokumen' => PengaturanSistem::pilihanAksenDokumen(),
            'dokumenConfig' => $pengaturan->dokumenConfig(),
            'qris' => $pengaturan->qrisConfig(),
            'bkdConfig' => $pengaturan->bkdConfig(),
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
        $data['unggahan_drive'] = $request->boolean('unggahan_drive');
        $data['repositori_publik_beranda'] = $request->boolean('repositori_publik_beranda');
        $data['obe_tampilkan_capaian_mahasiswa'] = $request->boolean('obe_tampilkan_capaian_mahasiswa');
        $data['tampilkan_kemiripan_mahasiswa'] = $request->boolean('tampilkan_kemiripan_mahasiswa');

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

        foreach (['pertemuan_per_semester', 'cuti_melahirkan_maks_hari', 'kehadiran_minimal', 'ambang_peringatan_absen', 'ambang_kemiripan_tugas', 'repositori_ukuran_maks_mb', 'obe_ambang_ketercapaian', 'obe_nilai_a_min', 'obe_nilai_b_min', 'obe_nilai_c_min', 'obe_nilai_d_min'] as $kolom) {
            if (array_key_exists($kolom, $data) && $data[$kolom] === null) {
                unset($data[$kolom]);
            }
        }

        if (array_key_exists('tema_aksen', $data) && trim((string) $data['tema_aksen']) === '') {
            unset($data['tema_aksen']);
        }

        if (array_key_exists('tema_dasbor', $data) && trim((string) $data['tema_dasbor']) === '') {
            $data['tema_dasbor'] = 'standar';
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

        $kolomPerpusOpsional = [
            'nama_perpustakaan',
            'nama_kepala_pustakawan',
            'lama_pinjam_default',
            'maks_eksemplar_per_anggota',
            'maks_perpanjangan_perpustakaan',
            'denda_maksimal_perpustakaan',
            'blokir_denda_melebihi',
            'blokir_terlambat_hari',
        ];
        foreach ($kolomPerpusOpsional as $kolomPerpus) {
            if (! Schema::hasColumn($pengaturan->getTable(), $kolomPerpus)) {
                unset($data[$kolomPerpus]);
            } elseif (array_key_exists($kolomPerpus, $data) && ($data[$kolomPerpus] === null || trim((string) $data[$kolomPerpus]) === '')) {
                if (in_array($kolomPerpus, ['nama_perpustakaan', 'nama_kepala_pustakawan'], true)) {
                    $data[$kolomPerpus] = null;
                } else {
                    unset($data[$kolomPerpus]);
                }
            }
        }

        foreach (PengaturanSistem::BKD_KOLOM as $kolomBkd) {
            if (! Schema::hasColumn($pengaturan->getTable(), $kolomBkd)) {
                unset($data[$kolomBkd]);
            } elseif (array_key_exists($kolomBkd, $data) && ($data[$kolomBkd] === null || trim((string) $data[$kolomBkd]) === '')) {
                unset($data[$kolomBkd]);
            }
        }

        $pengaturan->update($data);

        // Sinkronkan pengaturan sirkulasi ke tabel pengaturan_perpustakaan agar keduanya selalu selaras.
        $petaPerpus = [
            'denda_perpustakaan' => 'denda_per_hari',
            'lama_pinjam_default' => 'lama_pinjam_hari',
            'maks_eksemplar_per_anggota' => 'maks_pinjam',
            'maks_perpanjangan_perpustakaan' => 'maks_perpanjangan',
            'denda_maksimal_perpustakaan' => 'denda_maksimal',
            'blokir_denda_melebihi' => 'blokir_denda_melebihi',
            'blokir_terlambat_hari' => 'blokir_terlambat_hari',
        ];
        $sinkronPerpus = [];
        $tabelPerpus = (new PengaturanPerpustakaan)->getTable();
        foreach ($petaPerpus as $asal => $tujuan) {
            if (array_key_exists($asal, $data) && $data[$asal] !== null && Schema::hasColumn($tabelPerpus, $tujuan)) {
                $sinkronPerpus[$tujuan] = $data[$asal];
            }
        }
        if ($sinkronPerpus !== []) {
            PengaturanPerpustakaan::aktif()->update($sinkronPerpus);
        }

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
