<?php

namespace App\Http\Controllers;

use App\Http\Requests\MutasiAsetRequest;
use App\Models\Aset;
use App\Models\MutasiAset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class MutasiAsetController extends Controller
{
    public function store(Aset $aset, MutasiAsetRequest $request): RedirectResponse
    {
        $this->authorize('create', MutasiAset::class);

        $data = $request->validated();

        DB::transaction(function () use ($aset, $data, $request) {
            MutasiAset::create([
                'aset_id' => $aset->id,
                'lokasi_asal' => $aset->lokasi,
                'penanggung_jawab_asal' => $aset->penanggung_jawab,
                'lokasi_tujuan' => $data['lokasi_tujuan'],
                'penanggung_jawab_tujuan' => $data['penanggung_jawab_tujuan'] ?? $aset->penanggung_jawab,
                'tanggal' => $data['tanggal'],
                'keterangan' => $data['keterangan'] ?? null,
                'user_id' => $request->user()->id,
            ]);

            $aset->update([
                'lokasi' => $data['lokasi_tujuan'],
                'penanggung_jawab' => $data['penanggung_jawab_tujuan'] ?? $aset->penanggung_jawab,
            ]);
        });

        return redirect()->route('inventaris.aset.show', $aset)->with('sukses', 'Mutasi aset dicatat dan lokasi diperbarui.');
    }
}
