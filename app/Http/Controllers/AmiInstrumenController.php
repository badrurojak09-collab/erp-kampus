<?php

namespace App\Http\Controllers;

use App\Models\AmiInstrumen;
use App\Models\AmiPeriode;
use App\Models\Prodi;
use App\Models\SpmiStandar;
use App\Models\SpmiStandarIndikator;
use App\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AmiInstrumenController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        $instrumen = AmiInstrumen::with(['periode', 'standar', 'indikator', 'unitKerja', 'prodi'])
            ->when($request->filled('periode_id'), fn ($query) => $query->where('periode_id', $request->integer('periode_id')))
            ->when($request->filled('standar_id'), fn ($query) => $query->where('standar_id', $request->integer('standar_id')))
            ->when($request->filled('unit_kerja_id'), fn ($query) => $query->where('unit_kerja_id', $request->integer('unit_kerja_id')))
            ->when($request->filled('jawaban'), fn ($query) => $query->where('jawaban', $request->query('jawaban')))
            ->orderBy('periode_id')
            ->orderBy('id')
            ->get();

        return view('ami.instrumen.index', [
            'instrumen' => $instrumen,
            'rekap' => $this->rekapSkor($instrumen),
            'periode' => AmiPeriode::orderByDesc('tahun')->get(),
            'standar' => SpmiStandar::orderBy('nomor_urut')->orderBy('kode')->get(),
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
            'filter' => [
                'periode_id' => $request->query('periode_id'),
                'standar_id' => $request->query('standar_id'),
                'unit_kerja_id' => $request->query('unit_kerja_id'),
                'jawaban' => $request->query('jawaban'),
            ],
            'bisaKelola' => (bool) $request->user()?->isAdminSpmi(),
        ]);
    }

    public function create(): View
    {
        $this->pastikanKelolaSpmi();

        return view('ami.instrumen.form', $this->dataForm(new AmiInstrumen(['bobot' => 1])));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        AmiInstrumen::create($this->dataValid($request));

        return redirect()->route('ami.instrumen.index')->with('sukses', 'Butir instrumen disimpan.');
    }

    public function edit(AmiInstrumen $instrumen): View
    {
        $this->pastikanKelolaSpmi();

        return view('ami.instrumen.form', $this->dataForm($instrumen));
    }

    public function update(Request $request, AmiInstrumen $instrumen): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $instrumen->update($this->dataValid($request));

        return redirect()->route('ami.instrumen.index')->with('sukses', 'Butir instrumen diperbarui.');
    }

    public function destroy(AmiInstrumen $instrumen): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $instrumen->delete();

        return redirect()->route('ami.instrumen.index')->with('sukses', 'Butir instrumen dihapus.');
    }

    /**
     * Rekap skor kesesuaian per unit/prodi.
     *
     * @param  Collection<int, AmiInstrumen>  $instrumen
     * @return array<int, array<string, mixed>>
     */
    private function rekapSkor(Collection $instrumen): array
    {
        return $instrumen
            ->groupBy(fn (AmiInstrumen $item) => $item->unit_kerja_id
                ? 'unit:'.$item->unit_kerja_id
                : ($item->prodi_id ? 'prodi:'.$item->prodi_id : 'umum'))
            ->map(function (Collection $grup) {
                $pertama = $grup->first();
                $bobotDinilai = 0.0;
                $skor = 0.0;

                foreach ($grup as $item) {
                    if ($item->nilai === null) {
                        continue;
                    }

                    $bobotDinilai += (float) $item->bobot;
                    $skor += (float) $item->bobot * $item->nilai;
                }

                return [
                    'label' => $pertama->unitKerja?->nama ?? $pertama->prodi?->nama_lengkap ?? 'Umum',
                    'jumlah' => $grup->count(),
                    'terisi' => $grup->filter(fn (AmiInstrumen $item) => $item->nilai !== null)->count(),
                    'skor' => $bobotDinilai > 0 ? round($skor / $bobotDinilai * 100, 1) : 0.0,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(AmiInstrumen $instrumen): array
    {
        return [
            'instrumen' => $instrumen,
            'periode' => AmiPeriode::orderByDesc('tahun')->get(),
            'standar' => SpmiStandar::with('indikator')->orderBy('nomor_urut')->orderBy('kode')->get(),
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
            'prodi' => Prodi::orderBy('nama')->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dataValid(Request $request): array
    {
        $data = $request->validate([
            'periode_id' => ['required', 'integer', 'exists:ami_periode,id'],
            'standar_id' => ['required', 'integer', 'exists:spmi_standar,id'],
            'indikator_id' => ['nullable', 'integer', 'exists:spmi_standar_indikator,id'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerja,id'],
            'prodi_id' => ['nullable', 'integer', 'exists:prodi,id'],
            'pertanyaan' => ['required', 'string', 'max:3000'],
            'bobot' => ['nullable', 'numeric', 'min:0.01', 'max:999.99'],
            'jawaban' => ['nullable', Rule::in(array_keys(AmiInstrumen::opsiJawaban()))],
            'dasar_hukum' => ['nullable', 'string', 'max:2000'],
            'temuan' => ['nullable', 'string', 'max:3000'],
            'catatan' => ['nullable', 'string', 'max:3000'],
        ], [], [
            'periode_id' => 'periode AMI',
            'standar_id' => 'standar mutu',
            'pertanyaan' => 'pertanyaan instrumen',
        ]);

        if (! empty($data['indikator_id'])) {
            $indikator = SpmiStandarIndikator::find($data['indikator_id']);
            if ($indikator && $indikator->standar_id !== (int) $data['standar_id']) {
                throw ValidationException::withMessages(['indikator_id' => 'Indikator tidak sesuai dengan standar yang dipilih.']);
            }
        }

        $data['bobot'] = $data['bobot'] ?? 1;

        return $data;
    }
}
