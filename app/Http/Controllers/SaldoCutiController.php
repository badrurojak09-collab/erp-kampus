<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\SaldoCuti;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaldoCutiController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isAdminSdm(), 403);

        $tahun = $request->integer('tahun') ?: now()->year;

        $pegawai = Pegawai::query()
            ->with(['saldoCuti' => fn ($query) => $query->where('tahun', $tahun)])
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('sdm.saldo-cuti.index', compact('pegawai', 'tahun'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdminSdm(), 403);

        $data = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawai,id'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'saldo_awal' => ['required', 'integer', 'min:0', 'max:365'],
        ]);

        SaldoCuti::updateOrCreate(
            ['pegawai_id' => $data['pegawai_id'], 'tahun' => $data['tahun']],
            ['saldo_awal' => $data['saldo_awal']],
        );

        return redirect()
            ->route('sdm.saldo-cuti.index', ['tahun' => $data['tahun']])
            ->with('sukses', 'Saldo cuti berhasil disimpan.');
    }
}
