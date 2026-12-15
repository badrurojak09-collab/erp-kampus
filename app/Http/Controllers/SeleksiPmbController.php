<?php

namespace App\Http\Controllers;

use App\Models\GelombangPmb;
use App\Models\PendaftaranPmb;
use App\Services\PmbService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SeleksiPmbController extends Controller
{
    public function index(Request $request, PmbService $service): View
    {
        $this->authorize('viewAny', PendaftaranPmb::class);

        $service->tandaiGugurOtomatis();

        $gelombangList = GelombangPmb::orderByDesc('tahun')->orderByDesc('tanggal_buka')->get();

        $gelombang = null;
        if ($gelombangList->isNotEmpty()) {
            $gelombang = $request->filled('gelombang_id')
                ? $gelombangList->firstWhere('id', (int) $request->query('gelombang_id'))
                : ($gelombangList->firstWhere('status', 'dibuka') ?? $gelombangList->first());
        }

        $berskor = collect();
        $tanpaSkor = collect();

        if ($gelombang) {
            $berskor = PendaftaranPmb::with(['prodiPilihan1', 'prodiPilihan2', 'jalur'])
                ->where('gelombang_id', $gelombang->id)
                ->whereNotNull('skor_akhir')
                ->whereNotIn('status', ['gugur'])
                ->orderBy('prodi_pilihan_1_id')
                ->orderBy('peringkat')
                ->orderByDesc('skor_akhir')
                ->orderBy('id')
                ->get()
                ->groupBy('prodi_pilihan_1_id');

            $tanpaSkor = PendaftaranPmb::with(['prodiPilihan1'])
                ->where('gelombang_id', $gelombang->id)
                ->whereNull('skor_akhir')
                ->whereNotIn('status', ['gugur'])
                ->orderBy('nama')
                ->get();
        }

        return view('pmb.seleksi.index', [
            'gelombangList' => $gelombangList,
            'gelombang' => $gelombang,
            'berskor' => $berskor,
            'tanpaSkor' => $tanpaSkor,
            'cadanganPersen' => (int) config('pmb.cadangan_persen', 20),
        ]);
    }

    public function hitung(Request $request, PmbService $service): RedirectResponse
    {
        $this->authorize('viewAny', PendaftaranPmb::class);

        $gelombang = $this->gelombangDariRequest($request);
        $jumlah = $service->hitungPeringkat($gelombang);

        return redirect()
            ->route('pmb.seleksi.index', ['gelombang_id' => $gelombang->id])
            ->with('sukses', "Peringkat dihitung untuk {$jumlah} pendaftar.");
    }

    public function tetapkan(Request $request, PmbService $service): RedirectResponse
    {
        $this->authorize('viewAny', PendaftaranPmb::class);

        $gelombang = $this->gelombangDariRequest($request);
        $jumlah = $service->tetapkanStatus($gelombang);

        return redirect()
            ->route('pmb.seleksi.index', ['gelombang_id' => $gelombang->id])
            ->with('sukses', "Status seleksi ditetapkan untuk {$jumlah} pendaftar.");
    }

    private function gelombangDariRequest(Request $request): GelombangPmb
    {
        $data = $request->validate([
            'gelombang_id' => ['required', 'integer', 'exists:gelombang_pmb,id'],
        ], [], ['gelombang_id' => 'gelombang pendaftaran']);

        return GelombangPmb::findOrFail($data['gelombang_id']);
    }
}
