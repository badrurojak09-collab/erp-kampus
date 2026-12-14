<?php

namespace App\Http\Controllers;

use App\Http\Requests\MataKuliahRequest;
use App\Models\MataKuliah;
use App\Models\Prodi;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MataKuliahController extends Controller
{
    public function index(Request $request): View
    {
        $daftarMataKuliah = MataKuliah::query()
            ->cari($request->query('q'), ['kode', 'nama'])
            ->when($request->filled('prodi'), fn ($query) => $query->where('prodi_id', $request->integer('prodi')))
            ->with('prodi')
            ->orderBy('semester')
            ->orderBy('kode')
            ->paginate(10)
            ->withQueryString();

        return view('master.mata-kuliah.index', [
            'daftarMataKuliah' => $daftarMataKuliah,
            'daftarProdi' => $this->daftarProdi(),
            'kataKunci' => $request->query('q'),
            'prodiTerpilih' => $request->query('prodi'),
        ]);
    }

    public function create(): View
    {
        return view('master.mata-kuliah.form', [
            'mataKuliah' => new MataKuliah,
            'daftarProdi' => $this->daftarProdi(),
        ]);
    }

    public function store(MataKuliahRequest $request): RedirectResponse
    {
        MataKuliah::create($request->validated());

        return redirect()
            ->route('mata-kuliah.index')
            ->with('sukses', 'Data mata kuliah berhasil ditambahkan.');
    }

    public function show(MataKuliah $mataKuliah): RedirectResponse
    {
        return redirect()->route('mata-kuliah.edit', $mataKuliah);
    }

    public function edit(MataKuliah $mataKuliah): View
    {
        return view('master.mata-kuliah.form', [
            'mataKuliah' => $mataKuliah,
            'daftarProdi' => $this->daftarProdi(),
        ]);
    }

    public function update(MataKuliahRequest $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $mataKuliah->update($request->validated());

        return redirect()
            ->route('mata-kuliah.index')
            ->with('sukses', 'Data mata kuliah berhasil diperbarui.');
    }

    public function destroy(MataKuliah $mataKuliah): RedirectResponse
    {
        $mataKuliah->delete();

        return redirect()
            ->route('mata-kuliah.index')
            ->with('sukses', 'Data mata kuliah berhasil dihapus.');
    }

    /**
     * @return Collection<int, Prodi>
     */
    private function daftarProdi(): Collection
    {
        return Prodi::with('fakultas')->orderBy('nama')->get();
    }
}
