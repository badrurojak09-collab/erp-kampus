<?php

namespace App\Http\Controllers;

use App\Http\Requests\ObeCpmkRequest;
use App\Models\MataKuliah;
use App\Models\ObeCpl;
use App\Models\ObeCpmk;
use App\Models\ObeIndikator;
use App\Models\ObeSubCpmk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ObeCpmkController extends Controller
{
    public function index(Request $request): View
    {
        $daftar = ObeCpmk::with('mataKuliah')
            ->when($request->filled('mata_kuliah_id'), fn ($q) => $q->where('mata_kuliah_id', $request->mata_kuliah_id))
            ->orderBy('mata_kuliah_id')->orderBy('urutan')->paginate(20)->withQueryString();

        return view('obe.cpmk.index', ['daftar' => $daftar, 'daftarMk' => MataKuliah::orderBy('kode')->get()]);
    }

    public function create(Request $request): View
    {
        return view('obe.cpmk.form', ['item' => new ObeCpmk, 'daftarMk' => MataKuliah::orderBy('kode')->get(), 'mataKuliahId' => $request->mata_kuliah_id]);
    }

    public function store(ObeCpmkRequest $request): RedirectResponse
    {
        $cpmk = ObeCpmk::create($request->validated());

        return redirect()->route('obe.cpmk.index', ['mata_kuliah_id' => $cpmk->mata_kuliah_id])->with('sukses', 'CPMK berhasil ditambahkan.');
    }

    public function edit(ObeCpmk $cpmk): View
    {
        return view('obe.cpmk.form', ['item' => $cpmk, 'daftarMk' => MataKuliah::orderBy('kode')->get(), 'mataKuliahId' => $cpmk->mata_kuliah_id]);
    }

    public function update(ObeCpmkRequest $request, ObeCpmk $cpmk): RedirectResponse
    {
        $cpmk->update($request->validated());

        return redirect()->route('obe.cpmk.index', ['mata_kuliah_id' => $cpmk->mata_kuliah_id])->with('sukses', 'CPMK berhasil diperbarui.');
    }

    public function destroy(ObeCpmk $cpmk): RedirectResponse
    {
        $mkId = $cpmk->mata_kuliah_id;
        $cpmk->delete();

        return redirect()->route('obe.cpmk.index', ['mata_kuliah_id' => $mkId])->with('sukses', 'CPMK berhasil dihapus.');
    }

    public function cpl(ObeCpmk $cpmk): View
    {
        $prodiId = $cpmk->mataKuliah->prodi_id;
        $daftarCpl = ObeCpl::where('prodi_id', $prodiId)->orderBy('urutan')->get();
        $terpilih = $cpmk->cpl()->get()->keyBy('id');

        return view('obe.cpmk.cpl', ['cpmk' => $cpmk, 'daftarCpl' => $daftarCpl, 'terpilih' => $terpilih]);
    }

    public function simpanCpl(Request $request, ObeCpmk $cpmk): RedirectResponse
    {
        $pilihan = $request->input('cpl', []);
        $sinkron = [];
        foreach ($pilihan as $cplId => $data) {
            if (! empty($data['aktif'])) {
                $sinkron[$cplId] = ['bobot' => $data['bobot'] ?? null];
            }
        }
        $cpmk->cpl()->sync($sinkron);

        return redirect()->route('obe.cpmk.cpl', $cpmk)->with('sukses', 'Pemetaan CPMK-CPL berhasil disimpan.');
    }

    public function storeSub(Request $request, ObeCpmk $cpmk): RedirectResponse
    {
        ObeSubCpmk::create([
            'cpmk_id' => $cpmk->id,
            'kode' => $request->input('kode'),
            'deskripsi' => $request->input('deskripsi'),
            'urutan' => (int) $request->input('urutan', 0),
        ]);

        return back()->with('sukses', 'Sub-CPMK berhasil ditambahkan.');
    }

    public function destroySub(ObeSubCpmk $sub): RedirectResponse
    {
        $sub->delete();

        return back()->with('sukses', 'Sub-CPMK berhasil dihapus.');
    }

    public function storeIndikator(Request $request, ObeSubCpmk $sub): RedirectResponse
    {
        ObeIndikator::create([
            'sub_cpmk_id' => $sub->id,
            'kode' => $request->input('kode'),
            'deskripsi' => $request->input('deskripsi'),
            'urutan' => (int) $request->input('urutan', 0),
        ]);

        return back()->with('sukses', 'Indikator berhasil ditambahkan.');
    }

    public function destroyIndikator(ObeIndikator $indikator): RedirectResponse
    {
        $indikator->delete();

        return back()->with('sukses', 'Indikator berhasil dihapus.');
    }
}
