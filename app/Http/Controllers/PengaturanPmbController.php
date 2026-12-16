<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengaturanPmbRequest;
use App\Models\KuotaPmbProdi;
use App\Models\PengaturanPmb;
use App\Models\Prodi;
use App\Services\PmbService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PengaturanPmbController extends Controller
{
    public function edit(PmbService $service): View
    {
        $pengaturan = PengaturanPmb::aktif();
        $this->authorize('view', $pengaturan);

        $prodiKuota = Prodi::with('kuotaPmb')
            ->orderBy('nama')
            ->get()
            ->map(fn (Prodi $prodi) => [
                'prodi' => $prodi,
                'standar' => $service->standarProdi($prodi),
                'override' => $prodi->kuotaPmb,
            ]);

        return view('pmb.pengaturan.edit', [
            'pengaturan' => $pengaturan,
            'cadanganPersen' => (int) ($pengaturan->persen_cadangan ?? config('pmb.cadangan_persen', 20)),
            'modeKuota' => PengaturanPmb::MODE_KUOTA,
            'prodiKuota' => $prodiKuota,
        ]);
    }

    public function update(PengaturanPmbRequest $request): RedirectResponse
    {
        $pengaturan = PengaturanPmb::aktif();
        $this->authorize('update', $pengaturan);

        $data = $request->validated();
        $kuotaProdi = $data['kuota_prodi'] ?? null;
        unset($data['kuota_prodi']);

        $pengaturan->update($data);

        if (is_array($kuotaProdi)) {
            $prodiIds = Prodi::whereIn('id', array_map('intval', array_keys($kuotaProdi)))->pluck('id');

            foreach ($kuotaProdi as $prodiId => $nilai) {
                $prodiId = (int) $prodiId;
                if (! $prodiIds->contains($prodiId)) {
                    continue;
                }

                $daya = $nilai['daya_tampung'] ?? null;
                $kuota = $nilai['kuota'] ?? null;
                $daya = ($daya === '' || $daya === null) ? null : (int) $daya;
                $kuota = ($kuota === '' || $kuota === null) ? null : (int) $kuota;

                if ($daya === null && $kuota === null) {
                    KuotaPmbProdi::where('prodi_id', $prodiId)->delete();
                } else {
                    KuotaPmbProdi::updateOrCreate(
                        ['prodi_id' => $prodiId],
                        ['daya_tampung' => $daya, 'kuota' => $kuota],
                    );
                }
            }
        }

        return redirect()->route('pmb.pengaturan.edit')->with('sukses', 'Pengaturan PMB disimpan.');
    }
}
