<?php

namespace App\Http\Controllers;

use App\Models\AkreditasiProdi;
use App\Models\Prodi;
use App\Models\SpmiDokumen;
use App\Services\GoogleDriveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpmiController extends Controller
{
    public function index(): View
    {
        $dokumen = SpmiDokumen::with(['prodi', 'akreditasiProdi'])
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get();

        return view('spmi.index', [
            'dokumen' => $dokumen,
            'ringkasan' => [
                'dokumen' => $dokumen->count(),
                'berlaku' => $dokumen->where('status', 'berlaku')->count(),
                'prodi' => Prodi::count(),
                'akreditasi' => AkreditasiProdi::count(),
            ],
            'prodi' => Prodi::orderBy('nama')->get(),
            'bisaKelola' => (bool) auth()->user()?->hasAnyRole(['super_admin', 'admin_pmb']),
        ]);
    }

    public function unggah(Request $request, GoogleDriveService $drive): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['super_admin', 'admin_pmb']), 403);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'jenis' => ['required', 'in:'.implode(',', array_keys(SpmiDokumen::JENIS))],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'status' => ['required', 'in:'.implode(',', array_keys(SpmiDokumen::STATUS))],
            'prodi_id' => ['nullable', 'integer', 'exists:prodi,id'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:8192'],
        ]);

        $berkas = $request->file('file');
        $path = $berkas->store('spmi', 'unggahan');

        $dokumen = SpmiDokumen::create([
            'judul' => $data['judul'],
            'jenis' => $data['jenis'],
            'tahun' => $data['tahun'] ?? null,
            'status' => $data['status'],
            'prodi_id' => $data['prodi_id'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
            'file' => $path,
            'penyimpanan' => 'lokal',
        ]);

        $drive->unggahBerkasSpmi(
            $dokumen,
            $path,
            $berkas->getClientOriginalName(),
            $berkas->getMimeType() ?: 'application/octet-stream',
        );

        return back()->with('sukses', 'Dokumen SPMI disimpan.');
    }

    public function sinkronDrive(Request $request, GoogleDriveService $drive): RedirectResponse
    {
        abort_unless($request->user()?->hasAnyRole(['super_admin', 'admin_pmb']), 403);

        $hasil = $drive->unggahDokumenLama();

        return back()->with($hasil['berhasil'] > 0 || $hasil['gagal'] === 0 ? 'sukses' : 'gagal', $hasil['pesan']);
    }
}
