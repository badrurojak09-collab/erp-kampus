<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengaturanSistemRequest;
use App\Models\PengaturanSistem;
use App\Models\TahunAkademik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PengaturanSistemController extends Controller
{
    public function edit(): View
    {
        $pengaturan = PengaturanSistem::aktif();
        $this->authorize('view', $pengaturan);

        return view('pengaturan.sistem', [
            'pengaturan' => $pengaturan,
            'daftarTahun' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
            'tahunAktifId' => TahunAkademik::aktif()->value('id'),
            'jenis' => config('sistem.jenis', []),
        ]);
    }

    public function update(PengaturanSistemRequest $request): RedirectResponse
    {
        $pengaturan = PengaturanSistem::aktif();
        $this->authorize('update', $pengaturan);

        $data = $request->safe()->except(['logo', 'hapus_logo']);

        foreach (['pertemuan_per_semester', 'cuti_melahirkan_maks_hari'] as $kolom) {
            if (array_key_exists($kolom, $data) && $data[$kolom] === null) {
                unset($data[$kolom]);
            }
        }

        if ($request->boolean('hapus_logo') && $pengaturan->logo) {
            Storage::disk('unggahan')->delete($pengaturan->logo);
            $data['logo'] = null;
        }

        if ($request->hasFile('logo')) {
            if ($pengaturan->logo) {
                Storage::disk('unggahan')->delete($pengaturan->logo);
            }
            $data['logo'] = $request->file('logo')->store('sistem', 'unggahan');
        }

        $pengaturan->update($data);

        if (! empty($data['tahun_akademik_id'])) {
            TahunAkademik::whereKeyNot($data['tahun_akademik_id'])->update(['is_aktif' => false]);
            TahunAkademik::whereKey($data['tahun_akademik_id'])->update(['is_aktif' => true]);
        }

        return redirect()->route('pengaturan-sistem.edit')->with('sukses', 'Pengaturan sistem disimpan.');
    }
}
