<?php

namespace App\Http\Controllers;

use App\Http\Requests\AkreditasiInstitusiRequest;
use App\Models\AkreditasiInstitusi;
use App\Models\SpmiStandar;
use App\Services\AkreditasiPersiapanService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AkreditasiInstitusiController extends Controller
{
    public function edit(AkreditasiPersiapanService $persiapan): View
    {
        $institusi = AkreditasiInstitusi::aktif();
        $this->authorize('update', $institusi);

        return view('pmb.akreditasi.institusi', [
            'institusi' => $institusi,
            'riwayat' => AkreditasiInstitusi::orderByDesc('masa_berlaku_akhir')->orderByDesc('id')->get(),
            'persiapan' => $persiapan->ringkasan(null),
            'bisaKelola' => (bool) (auth()->user()?->isAdminPmb() || auth()->user()?->isAdminSpmi()),
        ]);
    }

    public function update(AkreditasiInstitusiRequest $request): RedirectResponse
    {
        $institusi = AkreditasiInstitusi::aktif();
        $this->authorize('update', $institusi);

        $data = $request->validated();
        $data['status'] = $data['status'] ?? ($institusi->status ?: 'aktif');

        if ($request->hasFile('file_sk')) {
            if ($institusi->file_sk && Storage::disk('unggahan')->exists($institusi->file_sk)) {
                Storage::disk('unggahan')->delete($institusi->file_sk);
            }
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($request->file('file_sk'), 'spmi/akreditasi', now()->year);
                $data['file_sk'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['file_sk_drive_id'] = $hasil['drive_id'];
                $data['file_sk_drive_url'] = $hasil['url'];
            } else {
                $data['file_sk'] = $request->file('file_sk')->store('spmi/akreditasi', 'unggahan');
                $data['file_sk_drive_id'] = null;
                $data['file_sk_drive_url'] = null;
            }
        }

        $institusi->update($data);

        return redirect()->route('akreditasi.index')->with('sukses', 'Data akreditasi institusi diperbarui.');
    }

    public function create(): View
    {
        $this->authorize('create', AkreditasiInstitusi::class);

        return view('pmb.akreditasi.institusi-form', [
            'akreditasi' => new AkreditasiInstitusi(['status' => 'aktif']),
        ]);
    }

    public function store(AkreditasiInstitusiRequest $request): RedirectResponse
    {
        $this->authorize('create', AkreditasiInstitusi::class);

        $data = $request->validated();
        $data['status'] = $data['status'] ?? 'aktif';

        if ($request->hasFile('file_sk')) {
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($request->file('file_sk'), 'spmi/akreditasi', now()->year);
                $data['file_sk'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['file_sk_drive_id'] = $hasil['drive_id'];
                $data['file_sk_drive_url'] = $hasil['url'];
            } else {
                $data['file_sk'] = $request->file('file_sk')->store('spmi/akreditasi', 'unggahan');
                $data['file_sk_drive_id'] = null;
                $data['file_sk_drive_url'] = null;
            }
        }

        AkreditasiInstitusi::create($data);

        return redirect()->route('akreditasi.institusi.edit')->with('sukses', 'Riwayat akreditasi institusi ditambahkan.');
    }

    public function editItem(AkreditasiInstitusi $akreditasi): View
    {
        $this->authorize('update', $akreditasi);

        return view('pmb.akreditasi.institusi-form', ['akreditasi' => $akreditasi]);
    }

    public function updateItem(AkreditasiInstitusiRequest $request, AkreditasiInstitusi $akreditasi): RedirectResponse
    {
        $this->authorize('update', $akreditasi);

        $data = $request->validated();
        $data['status'] = $data['status'] ?? ($akreditasi->status ?: 'aktif');

        if ($request->hasFile('file_sk')) {
            if ($akreditasi->file_sk && Storage::disk('unggahan')->exists($akreditasi->file_sk)) {
                Storage::disk('unggahan')->delete($akreditasi->file_sk);
            }
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($request->file('file_sk'), 'spmi/akreditasi', now()->year);
                $data['file_sk'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['file_sk_drive_id'] = $hasil['drive_id'];
                $data['file_sk_drive_url'] = $hasil['url'];
            } else {
                $data['file_sk'] = $request->file('file_sk')->store('spmi/akreditasi', 'unggahan');
                $data['file_sk_drive_id'] = null;
                $data['file_sk_drive_url'] = null;
            }
        }

        $akreditasi->update($data);

        return redirect()->route('akreditasi.institusi.edit')->with('sukses', 'Data akreditasi institusi diperbarui.');
    }

    public function destroy(Request $request, AkreditasiInstitusi $akreditasi): RedirectResponse
    {
        $this->authorize('delete', $akreditasi);

        if (AkreditasiInstitusi::count() <= 1) {
            return back()->with('gagal', 'Minimal satu data akreditasi institusi harus tersisa.');
        }

        if ($akreditasi->file_sk && Storage::disk('unggahan')->exists($akreditasi->file_sk)) {
            Storage::disk('unggahan')->delete($akreditasi->file_sk);
        }

        $akreditasi->delete();

        return redirect()->route('akreditasi.institusi.edit')->with('sukses', 'Riwayat akreditasi institusi dihapus.');
    }

    public function persiapan(AkreditasiPersiapanService $persiapan): View
    {
        return view('pmb.akreditasi.institusi-persiapan', [
            'riwayat' => AkreditasiInstitusi::orderByDesc('masa_berlaku_akhir')->orderByDesc('id')->get(),
            'persiapan' => $persiapan->ringkasan(null),
            'standar' => SpmiStandar::with('indikator')->orderBy('nomor_urut')->orderBy('kode')->get(),
            'bisaKelola' => (bool) (auth()->user()?->isAdminPmb() || auth()->user()?->isAdminSpmi()),
        ]);
    }
}
