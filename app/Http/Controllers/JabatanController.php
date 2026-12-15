<?php

namespace App\Http\Controllers;

use App\Http\Requests\JabatanRequest;
use App\Models\Jabatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JabatanController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Jabatan::class);

        $jabatan = Jabatan::query()->withCount('pegawai')->orderBy('nama')->paginate(15);

        return view('sdm.jabatan.index', compact('jabatan'));
    }

    public function create(): View
    {
        $this->authorize('create', Jabatan::class);

        return view('sdm.jabatan.form', ['jabatan' => new Jabatan]);
    }

    public function store(JabatanRequest $request): RedirectResponse
    {
        Jabatan::create($request->validated());

        return redirect()->route('sdm.jabatan.index')->with('sukses', 'Jabatan berhasil ditambahkan.');
    }

    public function edit(Jabatan $jabatan): View
    {
        $this->authorize('update', Jabatan::class);

        return view('sdm.jabatan.form', ['jabatan' => $jabatan]);
    }

    public function update(JabatanRequest $request, Jabatan $jabatan): RedirectResponse
    {
        $jabatan->update($request->validated());

        return redirect()->route('sdm.jabatan.index')->with('sukses', 'Jabatan berhasil diperbarui.');
    }

    public function destroy(Jabatan $jabatan): RedirectResponse
    {
        $this->authorize('delete', Jabatan::class);

        if ($jabatan->pegawai()->exists() || $jabatan->riwayatJabatan()->exists()) {
            return redirect()->route('sdm.jabatan.index')
                ->with('gagal', 'Jabatan masih dipakai dan tidak dapat dihapus.');
        }

        $jabatan->delete();

        return redirect()->route('sdm.jabatan.index')->with('sukses', 'Jabatan berhasil dihapus.');
    }
}
