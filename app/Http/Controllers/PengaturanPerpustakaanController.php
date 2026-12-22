<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengaturanPerpustakaanRequest;
use App\Models\PengaturanPerpustakaan;
use App\Models\PengaturanSistem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PengaturanPerpustakaanController extends Controller
{
    public function edit(): View
    {
        $this->authorize('update', PengaturanPerpustakaan::class);

        return view('perpustakaan.pengaturan.edit', [
            'pengaturan' => PengaturanPerpustakaan::aktif(),
        ]);
    }

    public function update(PengaturanPerpustakaanRequest $request): RedirectResponse
    {
        $pengaturan = PengaturanPerpustakaan::aktif();
        $validated = $request->validated();
        $tabel = $pengaturan->getTable();
        $data = [];

        foreach ($validated as $kolom => $nilai) {
            if (! Schema::hasColumn($tabel, $kolom)) {
                continue;
            }
            if ($nilai === null) {
                continue;
            }
            $data[$kolom] = $nilai;
        }

        $pengaturan->update($data);

        // Sinkronkan juga ke pengaturan_sistem bila kolomnya sudah tersedia.
        $sistem = PengaturanSistem::aktif();
        $tabelSistem = $sistem->getTable();
        $peta = [
            'denda_per_hari' => 'denda_perpustakaan',
            'lama_pinjam_hari' => 'lama_pinjam_default',
            'maks_pinjam' => 'maks_eksemplar_per_anggota',
            'maks_perpanjangan' => 'maks_perpanjangan_perpustakaan',
            'denda_maksimal' => 'denda_maksimal_perpustakaan',
            'blokir_denda_melebihi' => 'blokir_denda_melebihi',
            'blokir_terlambat_hari' => 'blokir_terlambat_hari',
        ];
        $sinkron = [];
        foreach ($peta as $asal => $tujuan) {
            if (array_key_exists($asal, $data) && Schema::hasColumn($tabelSistem, $tujuan)) {
                $sinkron[$tujuan] = $data[$asal];
            }
        }
        if ($sinkron !== []) {
            $sistem->update($sinkron);
        }

        return redirect()->route('perpustakaan.pengaturan.edit')->with('sukses', 'Pengaturan perpustakaan berhasil diperbarui.');
    }
}
