<?php

namespace App\Http\Controllers;

use App\Http\Requests\RiwayatPendidikanRequest;
use App\Models\Pegawai;
use App\Models\RiwayatPendidikan;
use Illuminate\Http\RedirectResponse;

class RiwayatPendidikanController extends Controller
{
    public function store(RiwayatPendidikanRequest $request, Pegawai $pegawai): RedirectResponse
    {
        $pegawai->riwayatPendidikan()->create($request->validated());

        return redirect()->route('sdm.pegawai.show', $pegawai)->with('sukses', 'Riwayat pendidikan ditambahkan.');
    }

    public function destroy(RiwayatPendidikan $riwayatPendidikan): RedirectResponse
    {
        abort_unless(request()->user()->isAdminSdm(), 403);

        $pegawai = $riwayatPendidikan->pegawai;
        $riwayatPendidikan->delete();

        return redirect()->route('sdm.pegawai.show', $pegawai)->with('sukses', 'Riwayat pendidikan dihapus.');
    }
}
