<?php

namespace App\Http\Controllers;

use App\Http\Requests\TarifHonorRequest;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\TarifHonor;
use App\Services\HonorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HonorController extends Controller
{
    public function index(Request $request, HonorService $service): View
    {
        $this->authorize('viewAny', TarifHonor::class);

        $data = $this->data($request, $service);

        return view('sdm.honor.index', $data);
    }

    public function bulanan(Request $request, HonorService $service): View
    {
        $this->authorize('viewAny', TarifHonor::class);

        $data = $this->data($request, $service);
        $data['rekapBulanan'] = $data['tahunAkademik']
            ? $service->rekapBulanan($data['tahunAkademik'], $data['prodiId'], $data['dosenId'])
            : collect();

        return view('sdm.honor.bulanan', $data);
    }

    public function tarif(Request $request): View
    {
        $this->authorize('update', TarifHonor::class);

        return view('sdm.honor.tarif', [
            'tarif' => TarifHonor::where('is_aktif', true)->latest('id')->first(),
            'riwayat' => TarifHonor::orderByDesc('id')->limit(10)->get(),
        ]);
    }

    public function tarifUpdate(TarifHonorRequest $request): RedirectResponse
    {
        $this->authorize('update', TarifHonor::class);

        TarifHonor::where('is_aktif', true)->update(['is_aktif' => false]);

        TarifHonor::create([
            'dasar' => $request->validated('dasar'),
            'nominal' => $request->validated('nominal'),
            'is_aktif' => true,
        ]);

        return redirect()->route('sdm.honor.tarif')->with('sukses', 'Tarif honor baru disimpan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Request $request, HonorService $service): array
    {
        $pengguna = $request->user();

        $daftarTahun = TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get();
        $tahunAkademik = $request->filled('tahun_akademik_id')
            ? TahunAkademik::find($request->integer('tahun_akademik_id'))
            : TahunAkademik::aktif()->first();

        $prodiId = $pengguna->isOperatorProdi()
            ? $pengguna->prodi_id
            : ($request->integer('prodi_id') ?: null);

        $dosenId = $pengguna->isDosen() ? $pengguna->dosen_id : null;

        $rekap = $tahunAkademik
            ? $service->rekap($tahunAkademik, $prodiId, $dosenId)
            : collect();

        return [
            'tahunAkademik' => $tahunAkademik,
            'daftarTahun' => $daftarTahun,
            'rekap' => $rekap,
            'tarif' => $service->tarifAktif(),
            'prodi' => Prodi::orderBy('nama')->get(),
            'prodiId' => $prodiId,
            'dosenId' => $dosenId,
            'totalHonor' => (float) $rekap->sum('honor_semester'),
            'totalSks' => (int) $rekap->sum('total_sks'),
            'totalJam' => (float) $rekap->sum('jam_semester'),
        ];
    }
}
