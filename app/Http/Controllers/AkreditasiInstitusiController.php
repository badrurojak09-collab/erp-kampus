<?php

namespace App\Http\Controllers;

use App\Http\Requests\AkreditasiInstitusiRequest;
use App\Models\AkreditasiInstitusi;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AkreditasiInstitusiController extends Controller
{
    public function edit(): View
    {
        $institusi = AkreditasiInstitusi::aktif();
        $this->authorize('update', $institusi);

        return view('pmb.akreditasi.institusi', ['institusi' => $institusi]);
    }

    public function update(AkreditasiInstitusiRequest $request): RedirectResponse
    {
        $institusi = AkreditasiInstitusi::aktif();
        $this->authorize('update', $institusi);

        $institusi->update($request->validated());

        return redirect()->route('akreditasi.index')->with('sukses', 'Data akreditasi institusi diperbarui.');
    }
}
