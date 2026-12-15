<?php

namespace App\Http\Controllers;

use App\Http\Requests\JenisCutiRequest;
use App\Models\JenisCuti;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JenisCutiController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', JenisCuti::class);

        $jenis = JenisCuti::query()->withCount('cuti')->orderBy('nama')->paginate(15);

        return view('sdm.jenis-cuti.index', compact('jenis'));
    }

    public function create(): View
    {
        $this->authorize('create', JenisCuti::class);

        return view('sdm.jenis-cuti.form', ['jenis' => new JenisCuti]);
    }

    public function store(JenisCutiRequest $request): RedirectResponse
    {
        JenisCuti::create([
            'kode' => $request->validated('kode'),
            'nama' => $request->validated('nama'),
            'butuh_saldo' => $request->boolean('butuh_saldo', true),
        ]);

        return redirect()->route('sdm.jenis-cuti.index')->with('sukses', 'Jenis cuti berhasil ditambahkan.');
    }

    public function edit(JenisCuti $jenisCuti): View
    {
        $this->authorize('update', JenisCuti::class);

        return view('sdm.jenis-cuti.form', ['jenis' => $jenisCuti]);
    }

    public function update(JenisCutiRequest $request, JenisCuti $jenisCuti): RedirectResponse
    {
        $jenisCuti->update([
            'kode' => $request->validated('kode'),
            'nama' => $request->validated('nama'),
            'butuh_saldo' => $request->boolean('butuh_saldo'),
        ]);

        return redirect()->route('sdm.jenis-cuti.index')->with('sukses', 'Jenis cuti berhasil diperbarui.');
    }

    public function destroy(JenisCuti $jenisCuti): RedirectResponse
    {
        $this->authorize('delete', JenisCuti::class);

        if ($jenisCuti->cuti()->exists()) {
            return redirect()->route('sdm.jenis-cuti.index')
                ->with('gagal', 'Jenis cuti sudah dipakai dan tidak dapat dihapus.');
        }

        $jenisCuti->delete();

        return redirect()->route('sdm.jenis-cuti.index')->with('sukses', 'Jenis cuti berhasil dihapus.');
    }
}
