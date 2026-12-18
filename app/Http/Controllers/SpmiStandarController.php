<?php

namespace App\Http\Controllers;

use App\Models\SpmiStandar;
use App\Models\SpmiStandarIndikator;
use App\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SpmiStandarController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        $standar = SpmiStandar::with(['indikator', 'unitKerja'])
            ->when($request->filled('kategori'), fn ($query) => $query->where('kategori', $request->query('kategori')))
            ->when($request->filled('q'), function ($query) use ($request) {
                $kata = $request->query('q');
                $query->where(fn ($sub) => $sub->where('nama', 'like', '%'.$kata.'%')
                    ->orWhere('kode', 'like', '%'.$kata.'%'));
            })
            ->orderBy('nomor_urut')
            ->orderBy('kode')
            ->get();

        return view('spmi.standar.index', [
            'standar' => $standar,
            'filter' => [
                'q' => $request->query('q'),
                'kategori' => $request->query('kategori'),
            ],
            'bisaKelola' => (bool) $request->user()?->isAdminSpmi(),
        ]);
    }

    public function create(): View
    {
        $this->pastikanKelolaSpmi();

        return view('spmi.standar.form', [
            'standar' => new SpmiStandar(['nomor_urut' => SpmiStandar::max('nomor_urut') + 1, 'is_aktif' => true]),
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        SpmiStandar::create($this->dataValid($request));

        return redirect()->route('spmi.standar.index')->with('sukses', 'Standar mutu disimpan.');
    }

    public function edit(SpmiStandar $standar): View
    {
        $this->pastikanKelolaSpmi();

        return view('spmi.standar.form', [
            'standar' => $standar,
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, SpmiStandar $standar): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $standar->update($this->dataValid($request, $standar));

        return redirect()->route('spmi.standar.index')->with('sukses', 'Standar mutu diperbarui.');
    }

    public function destroy(SpmiStandar $standar): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        if ($standar->items()->exists()) {
            return back()->with('gagal', 'Standar sudah dipakai pada siklus PPEPP atau temuan sehingga tidak dapat dihapus.');
        }

        $standar->delete();

        return redirect()->route('spmi.standar.index')->with('sukses', 'Standar mutu dihapus.');
    }

    public function indikatorStore(Request $request, SpmiStandar $standar): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $request->validate([
            'kode' => ['nullable', 'string', 'max:30'],
            'pernyataan' => ['required', 'string', 'max:2000'],
            'target' => ['nullable', 'string', 'max:100'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'dasar_hukum' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'pernyataan' => 'pernyataan indikator',
            'target' => 'target',
        ]);

        $standar->indikator()->create($data);

        return back()->with('sukses', 'Indikator standar mutu disimpan.');
    }

    public function indikatorDestroy(SpmiStandar $standar, SpmiStandarIndikator $indikator): RedirectResponse
    {
        $this->pastikanKelolaSpmi();
        abort_unless($indikator->standar_id === $standar->id, 404);

        if ($indikator->items()->exists() ?? false) {
            return back()->with('gagal', 'Indikator sudah dipakai.');
        }

        $indikator->delete();

        return back()->with('sukses', 'Indikator standar mutu dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataValid(Request $request, ?SpmiStandar $standar = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('spmi_standar', 'kode')->ignore($standar?->id)],
            'nomor_urut' => ['nullable', 'integer', 'min:0', 'max:999'],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(SpmiStandar::opsiKategori()))],
            'pernyataan' => ['required', 'string', 'max:5000'],
            'dasar_hukum' => ['nullable', 'string', 'max:2000'],
            'penanggung_jawab_unit_id' => ['nullable', 'integer', 'exists:unit_kerja,id'],
            'tahun_berlaku' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ]);

        $data['nomor_urut'] = $data['nomor_urut'] ?? 0;
        $data['is_aktif'] = $request->boolean('is_aktif');

        return $data;
    }
}
