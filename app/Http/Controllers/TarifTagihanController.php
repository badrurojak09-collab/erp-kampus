<?php

namespace App\Http\Controllers;

use App\Http\Requests\TarifTagihanRequest;
use App\Models\JenisTagihan;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\TarifTagihan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TarifTagihanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', TarifTagihan::class);

        $filter = $request->validate([
            'jenis_tagihan_id' => ['nullable', 'exists:jenis_tagihan,id'],
            'prodi_id' => ['nullable', 'exists:prodi,id'],
        ]);

        $tarif = TarifTagihan::query()
            ->with(['jenisTagihan', 'prodi', 'mahasiswa'])
            ->when($filter['jenis_tagihan_id'] ?? null, fn ($query, $jenis) => $query->where('jenis_tagihan_id', $jenis))
            ->when($filter['prodi_id'] ?? null, fn ($query, $prodi) => $query->where('prodi_id', $prodi))
            ->orderBy('jenis_tagihan_id')
            ->orderBy('prodi_id')
            ->orderByDesc('angkatan')
            ->paginate(20)
            ->withQueryString();

        return view('keuangan.tarif.index', [
            'tarif' => $tarif,
            'jenisTagihan' => JenisTagihan::orderBy('nama')->get(),
            'prodi' => Prodi::orderBy('nama')->get(),
            'filter' => $filter,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', TarifTagihan::class);

        return view('keuangan.tarif.form', $this->dataForm(new TarifTagihan));
    }

    public function store(TarifTagihanRequest $request): RedirectResponse
    {
        TarifTagihan::create($request->validated());

        return redirect()
            ->route('keuangan.tarif.index')
            ->with('sukses', 'Tarif tagihan berhasil ditambahkan.');
    }

    public function edit(TarifTagihan $tarif): View
    {
        $this->authorize('update', TarifTagihan::class);

        return view('keuangan.tarif.form', $this->dataForm($tarif));
    }

    public function update(TarifTagihanRequest $request, TarifTagihan $tarif): RedirectResponse
    {
        $tarif->update($request->validated());

        return redirect()
            ->route('keuangan.tarif.index')
            ->with('sukses', 'Tarif tagihan berhasil diperbarui.');
    }

    public function destroy(TarifTagihan $tarif): RedirectResponse
    {
        $this->authorize('delete', TarifTagihan::class);

        $tarif->delete();

        return redirect()
            ->route('keuangan.tarif.index')
            ->with('sukses', 'Tarif tagihan berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(TarifTagihan $tarif): array
    {
        return [
            'tarif' => $tarif,
            'jenisTagihan' => JenisTagihan::orderBy('nama')->get(),
            'prodi' => Prodi::orderBy('nama')->get(),
            'mahasiswa' => Mahasiswa::with('prodi')->orderBy('nama')->get(),
        ];
    }
}
