<?php

namespace App\Http\Controllers;

use App\Http\Requests\AkreditasiProdiRequest;
use App\Models\AkreditasiInstitusi;
use App\Models\AkreditasiProdi;
use App\Models\Prodi;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AkreditasiProdiController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', AkreditasiProdi::class);

        $daftar = AkreditasiProdi::with('prodi')
            ->get()
            ->sortBy(fn (AkreditasiProdi $a) => $a->prodi?->nama ?? '')
            ->values();

        return view('pmb.akreditasi.index', [
            'daftar' => $daftar,
            'institusi' => AkreditasiInstitusi::aktif(),
            'perluPerhatian' => $daftar->filter(fn (AkreditasiProdi $a) => in_array($a->status_kedaluwarsa, ['segera', 'kedaluwarsa'], true)),
            'prodiTanpaAkreditasi' => Prodi::whereDoesntHave('akreditasiProdi')->orderBy('nama')->get(),
            'batasBulan' => (int) config('pmb.akreditasi_peringatan_bulan', 6),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', AkreditasiProdi::class);

        return view('pmb.akreditasi.form', [
            'akreditasi' => new AkreditasiProdi,
            'prodi' => Prodi::whereDoesntHave('akreditasiProdi')->orderBy('nama')->get(),
        ]);
    }

    public function store(AkreditasiProdiRequest $request): RedirectResponse
    {
        $this->authorize('create', AkreditasiProdi::class);

        AkreditasiProdi::create($request->validated());

        return redirect()->route('akreditasi.index')->with('sukses', 'Data akreditasi prodi ditambahkan.');
    }

    public function edit(AkreditasiProdi $akreditasi): View
    {
        $this->authorize('update', $akreditasi);

        return view('pmb.akreditasi.form', [
            'akreditasi' => $akreditasi,
            'prodi' => Prodi::orderBy('nama')->get(),
        ]);
    }

    public function update(AkreditasiProdiRequest $request, AkreditasiProdi $akreditasi): RedirectResponse
    {
        $this->authorize('update', $akreditasi);

        $akreditasi->update($request->validated());

        return redirect()->route('akreditasi.index')->with('sukses', 'Data akreditasi prodi diperbarui.');
    }

    public function destroy(AkreditasiProdi $akreditasi): RedirectResponse
    {
        $this->authorize('delete', $akreditasi);

        $akreditasi->delete();

        return redirect()->route('akreditasi.index')->with('sukses', 'Data akreditasi prodi dihapus.');
    }
}
