<?php

namespace App\Http\Controllers;

use App\Models\AmiChecklistButir;
use App\Models\AmiPeriode;
use App\Models\MasterMutu;
use App\Models\SpmiStandar;
use App\Models\SpmiStandarIndikator;
use App\Models\SpmiTemplat;
use App\Services\TemplatMutuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AmiChecklistController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        $filterPeriode = (string) $request->query('periode_id', '');

        $butir = AmiChecklistButir::with(['periode', 'standar', 'indikator', 'jawabanMaster'])
            ->when($filterPeriode === 'bank', fn ($query) => $query->whereNull('periode_id'))
            ->when($filterPeriode !== '' && $filterPeriode !== 'bank', fn ($query) => $query->where('periode_id', (int) $filterPeriode))
            ->when($request->filled('q'), fn ($query) => $query->where('pertanyaan', 'like', '%'.$request->query('q').'%'))
            ->orderByRaw('periode_id is null desc')
            ->orderBy('periode_id')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        return view('ami.checklist.index', [
            'butir' => $butir,
            'periode' => AmiPeriode::orderByDesc('tahun')->orderByDesc('id')->get(),
            'templatChecklist' => SpmiTemplat::where('jenis', 'checklist')->orderBy('nama')->get(),
            'filter' => [
                'periode_id' => $filterPeriode,
                'q' => (string) $request->query('q', ''),
            ],
            'bisaKelola' => (bool) $request->user()?->isAdminSpmi(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->pastikanKelolaSpmi();

        $periodeId = $request->query('periode_id');
        $periodeId = $periodeId === 'bank' || $periodeId === '' ? null : ($periodeId !== null ? (int) $periodeId : null);

        return view('ami.checklist.form', $this->dataForm(new AmiChecklistButir([
            'periode_id' => $periodeId,
            'jenis_jawaban' => 'pilihan',
            'bobot' => 1,
            'urutan' => (AmiChecklistButir::where('periode_id', $periodeId)->max('urutan') + 1),
            'is_aktif' => true,
            'wajib_bukti' => false,
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        AmiChecklistButir::create($this->dataValid($request));

        return redirect()->route('ami.checklist.index')->with('sukses', 'Butir checklist AMI disimpan.');
    }

    public function edit(AmiChecklistButir $butir): View
    {
        $this->pastikanKelolaSpmi();

        return view('ami.checklist.form', $this->dataForm($butir));
    }

    public function update(Request $request, AmiChecklistButir $butir): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $butir->update($this->dataValid($request));

        return redirect()->route('ami.checklist.index')->with('sukses', 'Butir checklist AMI diperbarui.');
    }

    public function destroy(AmiChecklistButir $butir): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $butir->delete();

        return redirect()->route('ami.checklist.index')->with('sukses', 'Butir checklist AMI dihapus.');
    }

    public function salin(Request $request): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $request->validate([
            'dari_periode_id' => ['required', 'string'],
            'ke_periode_id' => ['required', 'integer', 'exists:ami_periode,id'],
        ], [], [
            'dari_periode_id' => 'periode sumber',
            'ke_periode_id' => 'periode tujuan',
        ]);

        $sumberId = $data['dari_periode_id'] === 'bank' ? null : (int) $data['dari_periode_id'];
        $tujuanId = (int) $data['ke_periode_id'];

        if ($sumberId === $tujuanId) {
            return back()->with('gagal', 'Periode sumber dan tujuan tidak boleh sama.');
        }

        if ($sumberId !== null && ! AmiPeriode::whereKey($sumberId)->exists()) {
            return back()->with('gagal', 'Periode sumber tidak ditemukan.');
        }

        $sumber = AmiChecklistButir::with(['standar', 'indikator', 'jawabanMaster'])
            ->where('periode_id', $sumberId)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $ditambah = 0;
        $dilewati = 0;

        foreach ($sumber as $item) {
            if (AmiChecklistButir::where('periode_id', $tujuanId)->where('pertanyaan', $item->pertanyaan)->exists()) {
                $dilewati++;

                continue;
            }

            AmiChecklistButir::create([
                'periode_id' => $tujuanId,
                'standar_id' => $item->standar_id,
                'indikator_id' => $item->indikator_id,
                'kode' => $item->kode,
                'pertanyaan' => $item->pertanyaan,
                'jenis_jawaban' => $item->jenis_jawaban,
                'jawaban_master_id' => $item->jawaban_master_id,
                'skala_min' => $item->skala_min,
                'skala_max' => $item->skala_max,
                'satuan' => $item->satuan,
                'bobot' => $item->bobot,
                'wajib_bukti' => $item->wajib_bukti,
                'urutan' => (AmiChecklistButir::where('periode_id', $tujuanId)->max('urutan') + 1),
                'is_aktif' => $item->is_aktif,
                'dasar_hukum' => $item->dasar_hukum,
            ]);
            $ditambah++;
        }

        return back()->with('sukses', "Salin checklist selesai: {$ditambah} ditambah, {$dilewati} dilewati.");
    }

    public function dariTemplat(Request $request, TemplatMutuService $service): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $request->validate([
            'templat_id' => ['required', 'integer', 'exists:spmi_templat,id'],
            'ke_periode_id' => ['nullable', 'integer', 'exists:ami_periode,id'],
        ], [], [
            'templat_id' => 'templat checklist',
            'ke_periode_id' => 'periode tujuan',
        ]);

        $templat = SpmiTemplat::findOrFail($data['templat_id']);

        if ($templat->jenis !== 'checklist') {
            return back()->with('gagal', 'Templat yang dipilih bukan templat checklist.');
        }

        $hasil = $service->muat($templat, $data['ke_periode_id'] ?? null);

        return back()->with('sukses', sprintf(
            'Checklist dari templat "%s": %d ditambah, %d dilewati.',
            $templat->nama,
            $hasil['ditambah'],
            $hasil['dilewati'],
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function dataForm(AmiChecklistButir $butir): array
    {
        return [
            'butir' => $butir,
            'periode' => AmiPeriode::orderByDesc('tahun')->orderByDesc('id')->get(),
            'standar' => SpmiStandar::with('indikator')->orderBy('nomor_urut')->orderBy('kode')->get(),
            'jawaban' => MasterMutu::opsi('jawaban_ami'),
            'jenisJawaban' => AmiChecklistButir::JENIS_JAWABAN,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function dataValid(Request $request): array
    {
        $data = $request->validate([
            'periode_id' => ['nullable', 'integer', 'exists:ami_periode,id'],
            'standar_id' => ['nullable', 'integer', 'exists:spmi_standar,id'],
            'indikator_id' => ['nullable', 'integer', 'exists:spmi_standar_indikator,id'],
            'kode' => ['nullable', 'string', 'max:30'],
            'pertanyaan' => ['required', 'string', 'max:3000'],
            'jenis_jawaban' => ['required', Rule::in(array_keys(AmiChecklistButir::JENIS_JAWABAN))],
            'jawaban_master_id' => ['nullable', 'integer', Rule::exists('spmi_master_acuan', 'id')->where('jenis', 'jawaban_ami')],
            'skala_min' => ['nullable', 'integer', 'min:0', 'max:100'],
            'skala_max' => ['nullable', 'integer', 'min:0', 'max:100'],
            'satuan' => ['nullable', 'string', 'max:30'],
            'bobot' => ['required', 'numeric', 'min:0.01', 'max:999.99'],
            'wajib_bukti' => ['nullable', 'boolean'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_aktif' => ['nullable', 'boolean'],
            'dasar_hukum' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'pertanyaan' => 'pertanyaan checklist',
            'jenis_jawaban' => 'jenis jawaban',
            'jawaban_master_id' => 'pilihan jawaban',
            'bobot' => 'bobot',
        ]);

        if ($data['jenis_jawaban'] === 'pilihan' && empty($data['jawaban_master_id'])) {
            throw ValidationException::withMessages(['jawaban_master_id' => 'Pilih jawaban dari master untuk jenis jawaban pilihan.']);
        }

        if ($data['jenis_jawaban'] === 'skala') {
            $data['skala_min'] = $data['skala_min'] ?? 1;
            $data['skala_max'] = $data['skala_max'] ?? 5;

            if ((int) $data['skala_min'] >= (int) $data['skala_max']) {
                throw ValidationException::withMessages(['skala_max' => 'Skala maksimum harus lebih besar dari skala minimum.']);
            }
        } else {
            $data['skala_min'] = null;
            $data['skala_max'] = null;
        }

        if ($data['jenis_jawaban'] !== 'pilihan') {
            $data['jawaban_master_id'] = null;
        }

        if (! empty($data['indikator_id']) && ! empty($data['standar_id'])) {
            $indikator = SpmiStandarIndikator::find($data['indikator_id']);

            if (! $indikator || $indikator->standar_id !== (int) $data['standar_id']) {
                throw ValidationException::withMessages(['indikator_id' => 'Indikator tidak sesuai dengan standar yang dipilih.']);
            }
        }

        $data['bobot'] = $data['bobot'] ?? 1;
        $data['urutan'] = $data['urutan'] ?? 0;
        $data['wajib_bukti'] = $request->boolean('wajib_bukti');
        $data['is_aktif'] = $request->boolean('is_aktif');

        return $data;
    }
}
