<?php

namespace App\Http\Controllers;

use App\Http\Requests\GelombangPmbRequest;
use App\Models\GelombangPmb;
use App\Models\Prodi;
use App\Services\PmbService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GelombangPmbController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', GelombangPmb::class);

        $gelombang = GelombangPmb::query()
            ->withCount('pendaftaran')
            ->cari($request->query('q'), ['nama'])
            ->orderByDesc('tahun')
            ->orderByDesc('tanggal_buka')
            ->paginate(15)
            ->withQueryString();

        return view('pmb.gelombang.index', [
            'gelombang' => $gelombang,
            'q' => $request->query('q'),
        ]);
    }

    public function create(PmbService $service): View
    {
        $this->authorize('create', GelombangPmb::class);

        $standar = ['kuota' => 0, 'daya_tampung' => 0];
        foreach (Prodi::orderBy('id')->get() as $prodi) {
            $hasil = $service->standarProdi($prodi);
            $standar['kuota'] += $hasil['kuota'];
            $standar['daya_tampung'] = max($standar['daya_tampung'], $hasil['daya_tampung']);
        }

        return view('pmb.gelombang.form', [
            'gelombang' => new GelombangPmb,
            'standar' => $standar,
            'modeStandar' => $service->modeStandar(),
        ]);
    }

    public function store(GelombangPmbRequest $request): RedirectResponse
    {
        $this->authorize('create', GelombangPmb::class);

        GelombangPmb::create($request->validated());

        return redirect()->route('pmb.gelombang.index')->with('sukses', 'Gelombang pendaftaran ditambahkan.');
    }

    public function edit(GelombangPmb $gelombang): View
    {
        $this->authorize('update', $gelombang);

        return view('pmb.gelombang.form', [
            'gelombang' => $gelombang,
            'standar' => null,
            'modeStandar' => app(PmbService::class)->modeStandar(),
        ]);
    }

    public function update(GelombangPmbRequest $request, GelombangPmb $gelombang): RedirectResponse
    {
        $this->authorize('update', $gelombang);

        $gelombang->update($request->validated());

        return redirect()->route('pmb.gelombang.index')->with('sukses', 'Gelombang pendaftaran diperbarui.');
    }

    public function destroy(GelombangPmb $gelombang): RedirectResponse
    {
        $this->authorize('delete', $gelombang);

        if ($gelombang->pendaftaran()->exists()) {
            return back()->withErrors(['gelombang' => 'Gelombang yang sudah punya pendaftar tidak bisa dihapus. Nonaktifkan saja.']);
        }

        $gelombang->delete();

        return redirect()->route('pmb.gelombang.index')->with('sukses', 'Gelombang pendaftaran dihapus.');
    }
}
