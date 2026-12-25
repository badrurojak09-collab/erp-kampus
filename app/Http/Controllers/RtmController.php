<?php

namespace App\Http\Controllers;

use App\Models\Rtm;
use App\Models\RtmTindakLanjut;
use App\Models\TahunAkademik;
use App\Services\PdfService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RtmController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        $rtm = Rtm::with('tahunAkademik')
            ->withCount('tindakLanjut')
            ->when($request->filled('tahun_akademik_id'), fn ($query) => $query->where('tahun_akademik_id', $request->integer('tahun_akademik_id')))
            ->when($request->filled('q'), fn ($query) => $query->where('agenda', 'like', '%'.$request->query('q').'%'))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return view('rtm.index', [
            'rtm' => $rtm,
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->get(),
            'filter' => [
                'tahun_akademik_id' => $request->query('tahun_akademik_id'),
                'q' => $request->query('q'),
            ],
            'bisaKelola' => (bool) $request->user()?->isAdminSpmi(),
        ]);
    }

    public function create(): View
    {
        $this->pastikanKelolaSpmi();

        return view('rtm.form', [
            'rtm' => new Rtm(['tanggal' => today()]),
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $this->dataValid($request);
        $lampiran = $request->file('lampiran');

        if ($lampiran) {
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($lampiran, 'spmi/rtm', now()->year);
                $data['lampiran'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['lampiran_drive_id'] = $hasil['drive_id'];
                $data['lampiran_drive_url'] = $hasil['url'];
            } else {
                $data['lampiran'] = $lampiran->store('spmi/rtm', 'unggahan');
                $data['lampiran_drive_id'] = null;
                $data['lampiran_drive_url'] = null;
            }
        }

        $rtm = Rtm::create($data);

        return redirect()->route('rtm.show', $rtm)->with('sukses', 'Rapat Tinjauan Manajemen disimpan.');
    }

    public function show(Rtm $rtm): View
    {
        $this->pastikanStafMutu();

        $rtm->load(['tahunAkademik', 'tindakLanjut']);

        return view('rtm.show', [
            'rtm' => $rtm,
            'bisaKelola' => (bool) auth()->user()?->isAdminSpmi(),
        ]);
    }

    public function edit(Rtm $rtm): View
    {
        $this->pastikanKelolaSpmi();

        return view('rtm.form', [
            'rtm' => $rtm,
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->get(),
        ]);
    }

    public function update(Request $request, Rtm $rtm): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $this->dataValid($request);
        $lampiran = $request->file('lampiran');

        if ($lampiran) {
            if ($rtm->lampiran && Storage::disk('unggahan')->exists($rtm->lampiran)) {
                Storage::disk('unggahan')->delete($rtm->lampiran);
            }
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($lampiran, 'spmi/rtm', now()->year);
                $data['lampiran'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['lampiran_drive_id'] = $hasil['drive_id'];
                $data['lampiran_drive_url'] = $hasil['url'];
            } else {
                $data['lampiran'] = $lampiran->store('spmi/rtm', 'unggahan');
                $data['lampiran_drive_id'] = null;
                $data['lampiran_drive_url'] = null;
            }
        }

        $rtm->update($data);

        return redirect()->route('rtm.show', $rtm)->with('sukses', 'Rapat Tinjauan Manajemen diperbarui.');
    }

    public function destroy(Rtm $rtm): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        if ($rtm->lampiran && Storage::disk('unggahan')->exists($rtm->lampiran)) {
            Storage::disk('unggahan')->delete($rtm->lampiran);
        }

        $rtm->delete();

        return redirect()->route('rtm.index')->with('sukses', 'Rapat Tinjauan Manajemen dihapus.');
    }

    public function tindakLanjutStore(Request $request, Rtm $rtm): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $rtm->tindakLanjut()->create($this->dataTindakLanjut($request));

        return back()->with('sukses', 'Tindak lanjut RTM disimpan.');
    }

    public function tindakLanjutUpdate(Request $request, Rtm $rtm, RtmTindakLanjut $tindakLanjut): RedirectResponse
    {
        $this->pastikanKelolaSpmi();
        abort_unless($tindakLanjut->rtm_id === $rtm->id, 404);

        $tindakLanjut->update($this->dataTindakLanjut($request));

        return back()->with('sukses', 'Tindak lanjut RTM diperbarui.');
    }

    public function tindakLanjutDestroy(Rtm $rtm, RtmTindakLanjut $tindakLanjut): RedirectResponse
    {
        $this->pastikanKelolaSpmi();
        abort_unless($tindakLanjut->rtm_id === $rtm->id, 404);

        $tindakLanjut->delete();

        return back()->with('sukses', 'Tindak lanjut RTM dihapus.');
    }

    public function pdf(Rtm $rtm, PdfService $pdf): Response
    {
        $this->pastikanStafMutu();

        $rtm->load(['tahunAkademik', 'tindakLanjut']);

        return $pdf->render('rtm.pdf', ['rtm' => $rtm], 'notulen-rtm-'.$rtm->id.'.pdf');
    }

    public function csv(): StreamedResponse
    {
        $this->pastikanStafMutu();

        $baris = Rtm::with('tahunAkademik')
            ->withCount(['tindakLanjut', 'tindakLanjut as tindak_lanjut_selesai' => fn ($query) => $query->where('status', 'selesai')])
            ->orderByDesc('tanggal')
            ->get()
            ->map(fn (Rtm $item) => [
                $item->tanggal?->format('d/m/Y') ?? '-',
                $item->tahunAkademik?->label ?? '-',
                $item->agenda,
                $item->tindak_lanjut_count,
                $item->tindak_lanjut_selesai,
            ])
            ->all();

        return $this->unduhCsv(
            'rekap-rtm.csv',
            ['Tanggal', 'Tahun Akademik', 'Agenda', 'Jumlah Tindak Lanjut', 'Tindak Lanjut Selesai'],
            $baris,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function dataValid(Request $request): array
    {
        return $request->validate([
            'tanggal' => ['required', 'date'],
            'tahun_akademik_id' => ['nullable', 'integer', 'exists:tahun_akademik,id'],
            'agenda' => ['required', 'string', 'max:5000'],
            'peserta' => ['nullable', 'string', 'max:3000'],
            'notulen' => ['nullable', 'string', 'max:10000'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png', 'max:8192'],
        ], [], [
            'tanggal' => 'tanggal RTM',
            'agenda' => 'agenda',
            'lampiran' => 'lampiran',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dataTindakLanjut(Request $request): array
    {
        return $request->validate([
            'uraian' => ['required', 'string', 'max:5000'],
            'penanggung_jawab' => ['nullable', 'string', 'max:150'],
            'tenggat' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(RtmTindakLanjut::STATUS))],
        ], [], [
            'uraian' => 'uraian tindak lanjut',
            'penanggung_jawab' => 'penanggung jawab',
        ]);
    }
}
