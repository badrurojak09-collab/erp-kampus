<?php

namespace App\Http\Controllers;

use App\Models\AmiAuditor;
use App\Models\AmiPeriode;
use App\Models\AmiTugas;
use App\Models\Prodi;
use App\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AmiTugasController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        $tugas = AmiTugas::with(['periode', 'auditor', 'unitKerja', 'prodi'])
            ->when($request->filled('periode_id'), fn ($query) => $query->where('periode_id', $request->integer('periode_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        return view('ami.tugas.index', [
            'tugas' => $tugas,
            'periode' => AmiPeriode::orderByDesc('tahun')->get(),
            'filter' => [
                'periode_id' => $request->query('periode_id'),
                'status' => $request->query('status'),
            ],
            'bisaKelola' => (bool) $request->user()?->isAdminSpmi(),
        ]);
    }

    public function create(): View
    {
        $this->pastikanKelolaSpmi();

        return view('ami.tugas.form', $this->dataForm(new AmiTugas(['status' => 'dijadwalkan', 'tanggal' => today()])));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        AmiTugas::create($this->dataValid($request));

        return redirect()->route('ami.tugas.index')->with('sukses', 'Jadwal audit disimpan.');
    }

    public function edit(AmiTugas $tugas): View
    {
        $this->pastikanKelolaSpmi();

        return view('ami.tugas.form', $this->dataForm($tugas));
    }

    public function update(Request $request, AmiTugas $tugas): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $tugas->update($this->dataValid($request));

        return redirect()->route('ami.tugas.index')->with('sukses', 'Jadwal audit diperbarui.');
    }

    public function destroy(AmiTugas $tugas): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $tugas->delete();

        return redirect()->route('ami.tugas.index')->with('sukses', 'Jadwal audit dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(AmiTugas $tugas): array
    {
        return [
            'tugas' => $tugas,
            'periode' => AmiPeriode::orderByDesc('tahun')->get(),
            'auditor' => AmiAuditor::orderBy('nama')->get(),
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
            'prodi' => Prodi::orderBy('nama')->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dataValid(Request $request): array
    {
        return $request->validate([
            'periode_id' => ['required', 'integer', 'exists:ami_periode,id'],
            'auditor_id' => ['required', 'integer', 'exists:ami_auditor,id'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerja,id'],
            'prodi_id' => ['nullable', 'integer', 'exists:prodi,id'],
            'tanggal' => ['required', 'date'],
            'ruang' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(array_keys(AmiTugas::STATUS))],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'periode_id' => 'periode AMI',
            'auditor_id' => 'auditor',
            'tanggal' => 'tanggal tugas',
        ]);
    }
}
