<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengaturanPmbRequest;
use App\Models\PengaturanPmb;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PengaturanPmbController extends Controller
{
    public function edit(): View
    {
        $pengaturan = PengaturanPmb::aktif();
        $this->authorize('view', $pengaturan);

        return view('pmb.pengaturan.edit', [
            'pengaturan' => $pengaturan,
            'cadanganPersen' => (int) config('pmb.cadangan_persen', 20),
        ]);
    }

    public function update(PengaturanPmbRequest $request): RedirectResponse
    {
        $pengaturan = PengaturanPmb::aktif();
        $this->authorize('update', $pengaturan);

        $pengaturan->update($request->validated());

        return redirect()->route('pmb.pengaturan.edit')->with('sukses', 'Pengaturan PMB disimpan.');
    }
}
