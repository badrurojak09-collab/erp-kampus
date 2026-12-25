<?php

namespace App\Http\Controllers;

use App\Http\Requests\MataKuliahRequest;
use App\Models\Kurikulum;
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
        return view('master.mata-kuliah.form', $this->dataForm(new MataKuliah));
    }

    public function store(MataKuliahRequest $request): RedirectResponse
    {
        $mataKuliah = MataKuliah::create($request->safe()->except('prasyarat'));
        $mataKuliah->prasyarat()->sync($request->input('prasyarat', []));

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
        return view('master.mata-kuliah.form', $this->dataForm($mataKuliah));
    }

    public function update(MataKuliahRequest $request, MataKuliah $mataKuliah): RedirectResponse
    {
        $mataKuliah->update($request->safe()->except('prasyarat'));
        $mataKuliah->prasyarat()->sync($request->input('prasyarat', []));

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
        return Prodi::aktif()->with('fakultas')->orderBy('nama')->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(MataKuliah $mataKuliah): array
    {
        return [
            'mataKuliah' => $mataKuliah,
            'daftarProdi' => $this->daftarProdi(),
            'daftarKurikulum' => Kurikulum::with('prodi')->orderBy('nama')->get(),
            'daftarPrasyarat' => MataKuliah::orderBy('kode')->get()
                ->where('id', '!=', $mataKuliah->id),
        ];
    }
}
