<?php

namespace App\Http\Controllers;

use App\Http\Requests\ObeCplRequest;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\ObeCpl;
use App\Models\Prodi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ObeCplController extends Controller
{
    public function index(Request $request): View
    {
        $daftar = ObeCpl::with(['prodi', 'kurikulum'])
            ->when($request->user()->isOperatorProdi(), fn ($q) => $q->where('prodi_id', $request->user()->prodi_id))
            ->when($request->filled('prodi_id'), fn ($q) => $q->where('prodi_id', $request->prodi_id))
            ->orderBy('prodi_id')->orderBy('urutan')->paginate(15)->withQueryString();

        return view('obe.cpl.index', ['daftar' => $daftar, 'daftarProdi' => Prodi::aktif()->orderBy('nama')->get()]);
    }

    public function create(): View
    {
        return view('obe.cpl.form', ['item' => new ObeCpl, 'daftarProdi' => Prodi::aktif()->orderBy('nama')->get(), 'daftarKurikulum' => Kurikulum::orderByDesc('tahun_mulai')->get()]);
    }

    public function store(ObeCplRequest $request): RedirectResponse
    {
        $cpl = ObeCpl::create($request->validated());

        return redirect()->route('obe.cpl.index')->with('sukses', 'CPL berhasil ditambahkan.');
    }

    public function edit(ObeCpl $cpl): View
    {
        return view('obe.cpl.form', ['item' => $cpl, 'daftarProdi' => Prodi::aktif()->orderBy('nama')->get(), 'daftarKurikulum' => Kurikulum::orderByDesc('tahun_mulai')->get()]);
    }

    public function update(ObeCplRequest $request, ObeCpl $cpl): RedirectResponse
    {
        $cpl->update($request->validated());

        return redirect()->route('obe.cpl.index')->with('sukses', 'CPL berhasil diperbarui.');
    }

    public function destroy(ObeCpl $cpl): RedirectResponse
    {
        $cpl->delete();

        return redirect()->route('obe.cpl.index')->with('sukses', 'CPL berhasil dihapus.');
    }

    public function matriks(ObeCpl $cpl): View
    {
        $mk = MataKuliah::where('prodi_id', $cpl->prodi_id)->orderBy('semester')->orderBy('kode')->get();
        $terpilih = $cpl->mataKuliah()->get()->keyBy('id');

        return view('obe.cpl.matriks', ['cpl' => $cpl, 'daftarMk' => $mk, 'terpilih' => $terpilih]);
    }

    public function simpanMatriks(Request $request, ObeCpl $cpl): RedirectResponse
    {
        $pilihan = $request->input('mk', []);
        $sinkron = [];
        foreach ($pilihan as $mkId => $data) {
            if (! empty($data['aktif'])) {
                $sinkron[$mkId] = ['bobot' => $data['bobot'] ?? null];
            }
        }
        $cpl->mataKuliah()->sync($sinkron);

        return redirect()->route('obe.cpl.matriks', $cpl)->with('sukses', 'Matriks CPL-MK berhasil disimpan.');
    }
}
