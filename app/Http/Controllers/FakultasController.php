<?php

namespace App\Http\Controllers;

use App\Http\Requests\FakultasRequest;
use App\Models\Fakultas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FakultasController extends Controller
{
    public function index(Request $request): View
    {
        $daftarFakultas = Fakultas::query()
            ->cari($request->query('q'), ['kode', 'nama', 'dekan'])
            ->withCount('prodi')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('master.fakultas.index', [
            'daftarFakultas' => $daftarFakultas,
            'kataKunci' => $request->query('q'),
        ]);
    }

    public function create(): View
    {
        return view('master.fakultas.form', ['fakultas' => new Fakultas]);
    }

    public function store(FakultasRequest $request): RedirectResponse
    {
        Fakultas::create($request->validated());

        return redirect()
            ->route('fakultas.index')
            ->with('sukses', 'Data fakultas berhasil ditambahkan.');
    }

    public function show(Fakultas $fakultas): RedirectResponse
    {
        return redirect()->route('fakultas.edit', $fakultas);
    }

    public function edit(Fakultas $fakultas): View
    {
        return view('master.fakultas.form', ['fakultas' => $fakultas]);
    }

    public function update(FakultasRequest $request, Fakultas $fakultas): RedirectResponse
    {
        $fakultas->update($request->validated());

        return redirect()
            ->route('fakultas.index')
            ->with('sukses', 'Data fakultas berhasil diperbarui.');
    }

    public function destroy(Fakultas $fakultas): RedirectResponse
    {
        if ($fakultas->prodi()->withTrashed()->exists()) {
            return back()->with('gagal', 'Fakultas tidak dapat dihapus karena masih memiliki program studi.');
        }

        $fakultas->delete();

        return redirect()
            ->route('fakultas.index')
            ->with('sukses', 'Data fakultas berhasil dihapus.');
    }
}
