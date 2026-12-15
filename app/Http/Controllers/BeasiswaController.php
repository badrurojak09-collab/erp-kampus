<?php

namespace App\Http\Controllers;

use App\Http\Requests\BeasiswaRequest;
use App\Models\Beasiswa;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BeasiswaController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Beasiswa::class);

        $beasiswa = Beasiswa::query()
            ->with(['tahunAkademik'])
            ->withCount('mahasiswa')
            ->orderByDesc('tahun_akademik_id')
            ->orderBy('nama')
            ->paginate(15);

        return view('keuangan.beasiswa.index', compact('beasiswa'));
    }

    public function create(): View
    {
        $this->authorize('create', Beasiswa::class);

        return view('keuangan.beasiswa.form', $this->dataForm(new Beasiswa));
    }

    public function store(BeasiswaRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $beasiswa = Beasiswa::create([
            'nama' => $data['nama'],
            'jenis_potongan' => $data['jenis_potongan'],
            'nilai' => $data['nilai'],
            'tahun_akademik_id' => $data['tahun_akademik_id'],
            'is_aktif' => $request->boolean('is_aktif', true),
        ]);
        $beasiswa->mahasiswa()->sync($data['mahasiswa'] ?? []);

        return redirect()
            ->route('keuangan.beasiswa.index')
            ->with('sukses', 'Beasiswa '.$beasiswa->nama.' berhasil ditambahkan.');
    }

    public function edit(Beasiswa $beasiswa): View
    {
        $this->authorize('update', Beasiswa::class);

        return view('keuangan.beasiswa.form', $this->dataForm($beasiswa));
    }

    public function update(BeasiswaRequest $request, Beasiswa $beasiswa): RedirectResponse
    {
        $data = $request->validated();
        $beasiswa->update([
            'nama' => $data['nama'],
            'jenis_potongan' => $data['jenis_potongan'],
            'nilai' => $data['nilai'],
            'tahun_akademik_id' => $data['tahun_akademik_id'],
            'is_aktif' => $request->boolean('is_aktif'),
        ]);
        $beasiswa->mahasiswa()->sync($data['mahasiswa'] ?? []);

        return redirect()
            ->route('keuangan.beasiswa.index')
            ->with('sukses', 'Beasiswa '.$beasiswa->nama.' berhasil diperbarui.');
    }

    public function destroy(Beasiswa $beasiswa): RedirectResponse
    {
        $this->authorize('delete', Beasiswa::class);

        if ($beasiswa->tagihan()->exists()) {
            return redirect()
                ->route('keuangan.beasiswa.index')
                ->with('gagal', 'Beasiswa sudah dipakai pada tagihan dan tidak dapat dihapus.');
        }

        $beasiswa->mahasiswa()->detach();
        $beasiswa->delete();

        return redirect()
            ->route('keuangan.beasiswa.index')
            ->with('sukses', 'Beasiswa berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(Beasiswa $beasiswa): array
    {
        return [
            'beasiswa' => $beasiswa,
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
            'mahasiswa' => Mahasiswa::with('prodi')->orderBy('nama')->get(),
            'prodi' => Prodi::orderBy('nama')->get(),
            'terpilih' => $beasiswa->exists
                ? $beasiswa->mahasiswa()->pluck('mahasiswa.id')->all()
                : [],
        ];
    }
}
