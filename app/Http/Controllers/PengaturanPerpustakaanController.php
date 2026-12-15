<?php

namespace App\Http\Controllers;

use App\Http\Requests\PengaturanPerpustakaanRequest;
use App\Models\PengaturanPerpustakaan;
use Illuminate\Http\RedirectResponse;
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
        PengaturanPerpustakaan::aktif()->update($request->validated());

        return redirect()->route('perpustakaan.pengaturan.edit')->with('sukses', 'Pengaturan perpustakaan berhasil diperbarui.');
    }
}
