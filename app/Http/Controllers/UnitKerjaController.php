<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnitKerjaRequest;
use App\Models\Fakultas;
use App\Models\Prodi;
use App\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UnitKerjaController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', UnitKerja::class);

        $unit = UnitKerja::query()
            ->with(['fakultas', 'prodi'])
            ->withCount('pegawai')
            ->orderBy('jenis')
            ->orderBy('nama')
            ->paginate(15);

        return view('sdm.unit-kerja.index', compact('unit'));
    }

    public function create(): View
    {
        $this->authorize('create', UnitKerja::class);

        return view('sdm.unit-kerja.form', $this->dataForm(new UnitKerja));
    }

    public function store(UnitKerjaRequest $request): RedirectResponse
    {
        UnitKerja::create($request->validated());

        return redirect()->route('sdm.unit-kerja.index')->with('sukses', 'Unit kerja berhasil ditambahkan.');
    }

    public function edit(UnitKerja $unitKerja): View
    {
        $this->authorize('update', UnitKerja::class);

        return view('sdm.unit-kerja.form', $this->dataForm($unitKerja));
    }

    public function update(UnitKerjaRequest $request, UnitKerja $unitKerja): RedirectResponse
    {
        $unitKerja->update($request->validated());

        return redirect()->route('sdm.unit-kerja.index')->with('sukses', 'Unit kerja berhasil diperbarui.');
    }

    public function destroy(UnitKerja $unitKerja): RedirectResponse
    {
        $this->authorize('delete', UnitKerja::class);

        if ($unitKerja->pegawai()->exists()) {
            return redirect()->route('sdm.unit-kerja.index')
                ->with('gagal', 'Unit kerja masih dipakai pegawai dan tidak dapat dihapus.');
        }

        $unitKerja->delete();

        return redirect()->route('sdm.unit-kerja.index')->with('sukses', 'Unit kerja berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(UnitKerja $unitKerja): array
    {
        return [
            'unitKerja' => $unitKerja,
            'fakultas' => Fakultas::orderBy('nama')->get(),
            'prodi' => Prodi::orderBy('nama')->get(),
        ];
    }
}
