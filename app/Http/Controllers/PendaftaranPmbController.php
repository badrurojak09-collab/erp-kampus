<?php

namespace App\Http\Controllers;

use App\Http\Requests\SkorPendaftaranRequest;
use App\Http\Requests\StatusPendaftaranRequest;
use App\Models\GelombangPmb;
use App\Models\JalurPmb;
use App\Models\PendaftaranPmb;
use App\Models\Prodi;
use App\Services\PmbService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PendaftaranPmbController extends Controller
{
    public function index(Request $request, PmbService $service): View
    {
        $this->authorize('viewAny', PendaftaranPmb::class);

        $service->tandaiGugurOtomatis();

        $filter = [
            'q' => $request->query('q'),
            'gelombang_id' => $request->query('gelombang_id'),
            'prodi_id' => $request->query('prodi_id'),
            'status' => $request->query('status'),
            'jalur_id' => $request->query('jalur_id'),
        ];

        $pendaftaran = PendaftaranPmb::query()
            ->with(['gelombang', 'jalur', 'prodiPilihan1'])
            ->when($filter['q'], fn ($query, $q) => $query->cari($q, ['nomor_pendaftaran', 'nama', 'nik', 'email', 'asal_sekolah']))
            ->when($filter['gelombang_id'], fn ($query, $id) => $query->where('gelombang_id', $id))
            ->when($filter['prodi_id'], fn ($query, $id) => $query->where('prodi_pilihan_1_id', $id))
            ->when($filter['status'], fn ($query, $status) => $query->where('status', $status))
            ->when($filter['jalur_id'], fn ($query, $id) => $query->where('jalur_id', $id))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('pmb.pendaftaran.index', [
            'pendaftaran' => $pendaftaran,
            'filter' => $filter,
            'gelombang' => GelombangPmb::orderByDesc('tahun')->orderByDesc('tanggal_buka')->get(),
            'prodi' => Prodi::orderBy('nama')->get(),
            'jalur' => JalurPmb::orderBy('nama')->get(),
        ]);
    }

    public function show(PendaftaranPmb $pendaftaran, PmbService $service): View
    {
        $this->authorize('view', $pendaftaran);

        $service->tandaiGugurOtomatis();
        $pendaftaran->refresh()->load(['gelombang', 'jalur', 'prodiPilihan1', 'prodiPilihan2', 'mahasiswa', 'diverifikasiOleh']);

        return view('pmb.pendaftaran.show', [
            'pendaftaran' => $pendaftaran,
            'pengaturan' => $service->pengaturan(),
        ]);
    }

    public function verifikasi(PendaftaranPmb $pendaftaran, PmbService $service): RedirectResponse
    {
        $this->authorize('verifikasi', $pendaftaran);

        $service->verifikasi($pendaftaran);

        return back()->with('sukses', 'Pendaftaran diverifikasi.');
    }

    public function skor(SkorPendaftaranRequest $request, PendaftaranPmb $pendaftaran, PmbService $service): RedirectResponse
    {
        $this->authorize('aturSkor', $pendaftaran);

        $service->simpanSkor(
            $pendaftaran,
            $request->filled('skor_rapor') ? (float) $request->input('skor_rapor') : null,
            $request->filled('skor_tes') ? (float) $request->input('skor_tes') : null,
        );

        return back()->with('sukses', 'Skor tersimpan. Jalankan hitung peringkat di menu Seleksi.');
    }

    public function status(StatusPendaftaranRequest $request, PendaftaranPmb $pendaftaran, PmbService $service): RedirectResponse
    {
        $this->authorize('aturStatus', $pendaftaran);

        if (in_array($pendaftaran->status, ['baru', 'daftar_ulang', 'gugur'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Status seleksi tidak bisa diubah untuk pendaftar ini.',
            ]);
        }

        $pendaftaran->update([
            'status' => $request->input('status'),
            'catatan' => $request->filled('catatan') ? $request->input('catatan') : $pendaftaran->catatan,
        ]);

        if ($request->input('status') === 'lulus') {
            $pendaftaran = $service->pastikanKodeDaftarUlang($pendaftaran);
        }

        return back()->with('sukses', 'Status seleksi diperbarui.');
    }

    public function daftarUlang(Request $request, PendaftaranPmb $pendaftaran, PmbService $service): RedirectResponse
    {
        $this->authorize('daftarUlang', $pendaftaran);

        $hasil = $service->daftarUlang($pendaftaran, $request->user());

        return redirect()
            ->route('pmb.pendaftaran.show', $hasil)
            ->with('sukses', 'Daftar ulang selesai. NIM '.$hasil->nim.' dan akun mahasiswa sudah dibuat.');
    }
}
