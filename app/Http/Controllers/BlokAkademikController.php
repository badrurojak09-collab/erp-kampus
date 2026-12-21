<?php

namespace App\Http\Controllers;

use App\Http\Requests\BlokAkademikRequest;
use App\Models\BlokAkademik;
use App\Models\TahunAkademik;
use App\Services\BlokAkademikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlokAkademikController extends Controller
{
    public function index(Request $request, BlokAkademikService $service): View
    {
        $this->authorize('viewAny', BlokAkademik::class);

        $pengguna = $request->user();
        $tahunId = $request->filled('tahun_akademik_id') ? $request->integer('tahun_akademik_id') : null;

        $daftar = BlokAkademik::query()
            ->with('tahunAkademik')
            ->withCount('mahasiswa')
            ->when($tahunId !== null, fn ($query) => $query->where('tahun_akademik_id', $tahunId))
            ->orderByDesc('tahun_akademik_id')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $blokSaya = $pengguna->isMahasiswa()
            ? $pengguna->mahasiswa?->blokAkademik()->with('tahunAkademik')->first()
            : null;

        return view('blok-akademik.index', [
            'daftar' => $daftar,
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
            'tahunTerpilih' => $tahunId,
            'blokSaya' => $blokSaya,
            'mode' => $service->mode(),
            'modeAktif' => $service->modeAktif(),
            'bisaKelola' => $pengguna->isAdminAkademik(),
        ]);
    }

    public function store(BlokAkademikRequest $request): RedirectResponse
    {
        $this->authorize('create', BlokAkademik::class);

        BlokAkademik::create($request->validated());

        return redirect()->route('blok-akademik.index')->with('sukses', 'Blok akademik berhasil dibuat.');
    }

    public function update(BlokAkademikRequest $request, BlokAkademik $blokAkademik): RedirectResponse
    {
        $this->authorize('update', $blokAkademik);

        $blokAkademik->update($request->validated());

        return redirect()->route('blok-akademik.index')->with('sukses', 'Blok akademik berhasil diperbarui.');
    }

    public function destroy(BlokAkademik $blokAkademik): RedirectResponse
    {
        $this->authorize('delete', $blokAkademik);

        $blokAkademik->delete();

        return redirect()->route('blok-akademik.index')->with('sukses', 'Blok akademik berhasil dihapus.');
    }
}
