<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProdiRequest;
use App\Models\Fakultas;
use App\Models\Prodi;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProdiController extends Controller
{
    public function index(Request $request): View
    {
        $daftarProdi = Prodi::query()
            ->cari($request->query('q'), ['kode_prodi', 'nama'])
            ->with('fakultas')
            ->withCount('mahasiswa')
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        return view('master.prodi.index', [
            'daftarProdi' => $daftarProdi,
            'kataKunci' => $request->query('q'),
        ]);
    }

    public function create(): View
    {
        return view('master.prodi.form', [
            'prodi' => new Prodi,
            'daftarFakultas' => $this->daftarFakultas(),
        ]);
    }

    public function store(ProdiRequest $request): RedirectResponse
    {
        Prodi::create($request->validated());

        return redirect()
            ->route('prodi.index')
            ->with('sukses', 'Data program studi berhasil ditambahkan.');
    }

    public function show(Prodi $prodi): RedirectResponse
    {
        return redirect()->route('prodi.edit', $prodi);
    }

    public function edit(Prodi $prodi): View
    {
        return view('master.prodi.form', [
            'prodi' => $prodi,
            'daftarFakultas' => $this->daftarFakultas(),
        ]);
    }

    public function update(ProdiRequest $request, Prodi $prodi): RedirectResponse
    {
        $prodi->update($request->validated());

        return redirect()
            ->route('prodi.index')
            ->with('sukses', 'Data program studi berhasil diperbarui.');
    }

    public function toggleAktif(Prodi $prodi): RedirectResponse
    {
        $prodi->update(['aktif' => ! $prodi->aktif]);

        return redirect()
            ->route('prodi.index')
            ->with('sukses', $prodi->aktif ? 'Program studi diaktifkan.' : 'Program studi dinonaktifkan.');
    }

    public function aktifkan(Prodi $prodi): RedirectResponse
    {
        $prodi->update(['aktif' => true]);

        return redirect()->route('prodi.index')->with('sukses', 'Program studi diaktifkan.');
    }

    public function nonaktifkan(Prodi $prodi): RedirectResponse
    {
        $prodi->update(['aktif' => false]);

        return redirect()->route('prodi.index')->with('sukses', 'Program studi dinonaktifkan.');
    }

    public function destroy(Prodi $prodi): RedirectResponse
    {
        if ($prodi->mahasiswa()->withTrashed()->exists()
            || $prodi->dosen()->withTrashed()->exists()
            || $prodi->mataKuliah()->withTrashed()->exists()) {
            return back()->with('gagal', 'Program studi tidak dapat dihapus karena masih dipakai oleh data lain.');
        }

        $prodi->delete();

        return redirect()
            ->route('prodi.index')
            ->with('sukses', 'Data program studi berhasil dihapus.');
    }

    /**
     * @return Collection<int, Fakultas>
     */
    private function daftarFakultas()
    {
        return Fakultas::orderBy('nama')->get();
    }
}
