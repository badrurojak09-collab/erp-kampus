<?php

namespace App\Http\Controllers;

use App\Http\Requests\RiwayatJabatanRequest;
use App\Models\Pegawai;
use App\Models\RiwayatJabatan;
use Illuminate\Http\RedirectResponse;

class RiwayatJabatanController extends Controller
{
    public function store(RiwayatJabatanRequest $request, Pegawai $pegawai): RedirectResponse
    {
        $pegawai->riwayatJabatan()->create($request->validated());

        return redirect()->route('sdm.pegawai.show', $pegawai)->with('sukses', 'Riwayat jabatan ditambahkan.');
    }

    public function destroy(RiwayatJabatan $riwayatJabatan): RedirectResponse
    {
        abort_unless(request()->user()->isAdminSdm(), 403);

        $pegawai = $riwayatJabatan->pegawai;
        $riwayatJabatan->delete();

        return redirect()->route('sdm.pegawai.show', $pegawai)->with('sukses', 'Riwayat jabatan dihapus.');
    }
}
