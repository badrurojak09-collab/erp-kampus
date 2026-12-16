<?php

namespace App\Http\Controllers;

use App\Http\Requests\KontenWebsiteRequest;
use App\Models\PengaturanSistem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class KontenWebsiteController extends Controller
{
    public function edit(): View
    {
        $pengaturan = PengaturanSistem::aktif();
        $this->authorize('view', $pengaturan);

        return view('konten-website.edit', [
            'pengaturan' => $pengaturan,
            'jenis' => config('sistem.jenis', []),
            'sosialMedia' => PengaturanSistem::SOSIAL_MEDIA,
        ]);
    }

    public function update(KontenWebsiteRequest $request): RedirectResponse
    {
        $pengaturan = PengaturanSistem::aktif();
        $this->authorize('update', $pengaturan);

        $data = $request->safe()->except(['logo', 'hapus_logo', 'foto', 'hapus_foto']);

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

        if ($request->boolean('hapus_foto') && $pengaturan->foto) {
            Storage::disk('unggahan')->delete($pengaturan->foto);
            $data['foto'] = null;
        }

        if ($request->hasFile('foto')) {
            if ($pengaturan->foto) {
                Storage::disk('unggahan')->delete($pengaturan->foto);
            }
            $data['foto'] = $request->file('foto')->store('konten', 'unggahan');
        }

        $pengaturan->update($data);

        return redirect()->route('konten-website.edit')->with('sukses', 'Konten website disimpan.');
    }
}
