<?php

namespace App\Http\Controllers;

use App\Models\AmiPeriode;
use App\Models\Prodi;
use App\Models\SpmiStandar;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AmiPeriodeController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        $periode = AmiPeriode::with('tahunAkademik')
            ->withCount(['tugas', 'instrumen', 'temuan'])
            ->when($request->filled('tahun'), fn ($query) => $query->where('tahun', $request->integer('tahun')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get();

        return view('ami.periode.index', [
            'periode' => $periode,
            'filter' => [
                'tahun' => $request->query('tahun'),
                'status' => $request->query('status'),
            ],
            'bisaKelola' => (bool) $request->user()?->isAdminSpmi(),
        ]);
    }

    public function create(): View
    {
        $this->pastikanKelolaSpmi();

        return view('ami.periode.form', $this->dataForm(new AmiPeriode([
            'tahun' => (int) now()->year,
            'status' => 'direncanakan',
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        AmiPeriode::create($this->dataValid($request));

        return redirect()->route('ami.periode.index')->with('sukses', 'Periode AMI disimpan.');
    }

    public function edit(AmiPeriode $periode): View
    {
        $this->pastikanKelolaSpmi();

        return view('ami.periode.form', $this->dataForm($periode));
    }

    public function update(Request $request, AmiPeriode $periode): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $periode->update($this->dataValid($request));

        return redirect()->route('ami.periode.index')->with('sukses', 'Periode AMI diperbarui.');
    }

    public function destroy(AmiPeriode $periode): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $periode->delete();

        return redirect()->route('ami.periode.index')->with('sukses', 'Periode AMI dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(AmiPeriode $periode): array
    {
        return [
            'periode' => $periode,
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->get(),
            'prodi' => Prodi::orderBy('nama')->get(),
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
            'standar' => SpmiStandar::orderBy('nomor_urut')->orderBy('kode')->get(),
            'terpilih' => [
                'prodi_ids' => array_map('intval', (array) old('prodi_ids', $periode->prodi_ids ?? [])),
                'unit_ids' => array_map('intval', (array) old('unit_ids', $periode->unit_ids ?? [])),
                'standar_ids' => array_map('intval', (array) old('standar_ids', $periode->standar_ids ?? [])),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dataValid(Request $request): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'tahun_akademik_id' => ['nullable', 'integer', 'exists:tahun_akademik,id'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', Rule::in(array_keys(AmiPeriode::STATUS))],
            'lingkup' => ['nullable', 'string', 'max:3000'],
            'keterangan' => ['nullable', 'string', 'max:3000'],
            'prodi_ids' => ['nullable', 'array'],
            'prodi_ids.*' => ['integer', 'exists:prodi,id'],
            'unit_ids' => ['nullable', 'array'],
            'unit_ids.*' => ['integer', 'exists:unit_kerja,id'],
            'standar_ids' => ['nullable', 'array'],
            'standar_ids.*' => ['integer', 'exists:spmi_standar,id'],
        ], [], [
            'nama' => 'nama periode',
            'tahun_akademik_id' => 'tahun akademik',
            'standar_ids' => 'standar diaudit',
        ]);

        $data['prodi_ids'] = array_values(array_unique(array_map('intval', (array) ($data['prodi_ids'] ?? []))));
        $data['unit_ids'] = array_values(array_unique(array_map('intval', (array) ($data['unit_ids'] ?? []))));
        $data['standar_ids'] = array_values(array_unique(array_map('intval', (array) ($data['standar_ids'] ?? []))));

        return $data;
    }
}
