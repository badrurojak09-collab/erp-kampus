<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\SpmiPpepItem;
use App\Models\SpmiSiklus;
use App\Models\SpmiStandar;
use App\Models\SpmiStandarIndikator;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use App\Services\PdfService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SpmiSiklusController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanStafMutu();

        $siklus = SpmiSiklus::with(['tahunAkademik', 'items'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('tahun_akademik_id'), fn ($query) => $query->where('tahun_akademik_id', $request->integer('tahun_akademik_id')))
            ->orderByDesc('id')
            ->get();

        return view('spmi.siklus.index', [
            'siklus' => $siklus,
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->get(),
            'filter' => [
                'status' => $request->query('status'),
                'tahun_akademik_id' => $request->query('tahun_akademik_id'),
            ],
            'bisaKelola' => (bool) $request->user()?->isAdminSpmi(),
        ]);
    }

    public function create(): View
    {
        $this->pastikanKelolaSpmi();

        return view('spmi.siklus.form', [
            'siklus' => new SpmiSiklus(['status' => 'direncanakan']),
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $siklus = SpmiSiklus::create($this->dataValid($request));

        return redirect()->route('spmi.siklus.show', $siklus)->with('sukses', 'Siklus PPEPP dibuat.');
    }

    public function show(Request $request, SpmiSiklus $siklus): View
    {
        $this->pastikanStafMutu();

        $siklus->load(['tahunAkademik', 'items.standar', 'items.indikator', 'items.pegawai', 'items.unitKerja', 'items.pengendalianPegawai', 'items.diverifikasiOleh']);

        $tahap = $request->query('tahap', 'penetapan');
        if (! array_key_exists($tahap, SpmiSiklus::TAHAP)) {
            $tahap = 'penetapan';
        }

        return view('spmi.siklus.show', [
            'siklus' => $siklus,
            'tahap' => $tahap,
            'standar' => SpmiStandar::with('indikator')->where('is_aktif', true)->orderBy('nomor_urut')->orderBy('kode')->get(),
            'pegawai' => Pegawai::orderBy('nama')->get(),
            'unitKerja' => UnitKerja::orderBy('nama')->get(),
            'bisaKelola' => (bool) $request->user()?->isAdminSpmi(),
        ]);
    }

    public function edit(SpmiSiklus $siklus): View
    {
        $this->pastikanKelolaSpmi();

        return view('spmi.siklus.form', [
            'siklus' => $siklus,
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->get(),
        ]);
    }

    public function update(Request $request, SpmiSiklus $siklus): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $siklus->update($this->dataValid($request));

        return redirect()->route('spmi.siklus.show', $siklus)->with('sukses', 'Siklus PPEPP diperbarui.');
    }

    public function destroy(SpmiSiklus $siklus): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $siklus->delete();

        return redirect()->route('spmi.siklus.index')->with('sukses', 'Siklus PPEPP dihapus.');
    }

    public function statusUpdate(Request $request, SpmiSiklus $siklus): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(SpmiSiklus::STATUS))],
        ]);

        $siklus->update($data);

        return back()->with('sukses', 'Status siklus PPEPP diperbarui.');
    }

    public function itemStore(Request $request, SpmiSiklus $siklus): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $data = $request->validate([
            'standar_id' => ['required', 'integer', 'exists:spmi_standar,id'],
            'indikator_id' => ['nullable', 'integer', 'exists:spmi_standar_indikator,id'],
            'target' => ['nullable', 'numeric', 'min:0'],
            'satuan' => ['nullable', 'string', 'max:30'],
            'pegawai_id' => ['nullable', 'integer', 'exists:pegawai,id'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerja,id'],
            'jadwal_mulai' => ['nullable', 'date'],
            'jadwal_selesai' => ['nullable', 'date', 'after_or_equal:jadwal_mulai'],
        ], [], [
            'standar_id' => 'standar mutu',
            'indikator_id' => 'indikator',
            'pegawai_id' => 'penanggung jawab',
        ]);

        if (! empty($data['indikator_id'])) {
            $indikator = SpmiStandarIndikator::find($data['indikator_id']);
            if ($indikator && $indikator->standar_id !== (int) $data['standar_id']) {
                return back()->withErrors(['indikator_id' => 'Indikator tidak sesuai dengan standar yang dipilih.'])->withInput();
            }
        }

        $data['satuan'] = $data['satuan'] ?? '%';
        $siklus->items()->create($data);

        return redirect()->route('spmi.siklus.show', ['siklus' => $siklus, 'tahap' => 'penetapan'])->with('sukses', 'Sasaran penetapan ditambahkan.');
    }

    public function itemUpdate(Request $request, SpmiSiklus $siklus, SpmiPpepItem $item): RedirectResponse
    {
        $this->pastikanKelolaSpmi();
        abort_unless($item->siklus_id === $siklus->id, 404);

        $data = $request->validate([
            'target' => ['nullable', 'numeric', 'min:0'],
            'satuan' => ['nullable', 'string', 'max:30'],
            'pegawai_id' => ['nullable', 'integer', 'exists:pegawai,id'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerja,id'],
            'jadwal_mulai' => ['nullable', 'date'],
            'jadwal_selesai' => ['nullable', 'date'],
            'realisasi' => ['nullable', 'numeric', 'min:0'],
            'catatan_pelaksanaan' => ['nullable', 'string', 'max:5000'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:8192'],
            'tercapai' => ['nullable', 'boolean'],
            'analisis_evaluasi' => ['nullable', 'string', 'max:5000'],
            'rekomendasi_evaluasi' => ['nullable', 'string', 'max:5000'],
            'tindakan_koreksi' => ['nullable', 'string', 'max:5000'],
            'pengendalian_pegawai_id' => ['nullable', 'integer', 'exists:pegawai,id'],
            'tenggat' => ['nullable', 'date'],
            'status_pengendalian' => ['nullable', Rule::in(array_keys(SpmiPpepItem::STATUS_PENGENDALIAN))],
            'tindak_lanjut' => ['nullable', 'string', 'max:5000'],
            'verifikasi_catatan' => ['nullable', 'string', 'max:5000'],
            'rencana_peningkatan' => ['nullable', 'string', 'max:5000'],
        ]);

        $kolom = [
            'target', 'satuan', 'pegawai_id', 'unit_kerja_id', 'jadwal_mulai', 'jadwal_selesai',
            'realisasi', 'catatan_pelaksanaan', 'tercapai', 'analisis_evaluasi', 'rekomendasi_evaluasi',
            'tindakan_koreksi', 'pengendalian_pegawai_id', 'tenggat', 'status_pengendalian',
            'tindak_lanjut', 'verifikasi_catatan', 'rencana_peningkatan',
        ];

        $data = array_intersect_key($data, array_flip($kolom));

        if (array_key_exists('tercapai', $data)) {
            $nilai = $data['tercapai'];
            $data['tercapai'] = ($nilai === null || $nilai === '') ? null : (bool) $nilai;
        }

        if (array_key_exists('status_pengendalian', $data) && blank($data['status_pengendalian'])) {
            $data['status_pengendalian'] = 'belum';
        }

        if ($request->hasFile('lampiran')) {
            $unggahan = app(UnggahanService::class);
            if ($unggahan->gdriveAktif()) {
                $hasil = $unggahan->simpan($request->file('lampiran'), 'spmi/lampiran', now()->year);
                $data['lampiran'] = $hasil['driver'] === 'lokal' ? $hasil['path'] : null;
                $data['lampiran_drive_id'] = $hasil['drive_id'];
                $data['lampiran_drive_url'] = $hasil['url'];
            } else {
                $data['lampiran'] = $request->file('lampiran')->store('spmi/lampiran', 'unggahan');
                $data['lampiran_drive_id'] = null;
                $data['lampiran_drive_url'] = null;
            }
        }

        $item->update($data);

        return back()->with('sukses', 'Data sasaran PPEPP diperbarui.');
    }

    public function itemVerifikasi(Request $request, SpmiSiklus $siklus, SpmiPpepItem $item): RedirectResponse
    {
        $this->pastikanKelolaSpmi();
        abort_unless($item->siklus_id === $siklus->id, 404);

        $data = $request->validate([
            'verifikasi_catatan' => ['nullable', 'string', 'max:5000'],
        ]);

        $item->update([
            'verifikasi_catatan' => $data['verifikasi_catatan'] ?? null,
            'diverifikasi_oleh_id' => $request->user()->id,
            'diverifikasi_at' => now(),
        ]);

        return back()->with('sukses', 'Verifikasi pengendalian disimpan.');
    }

    public function itemDestroy(SpmiSiklus $siklus, SpmiPpepItem $item): RedirectResponse
    {
        $this->pastikanKelolaSpmi();
        abort_unless($item->siklus_id === $siklus->id, 404);

        $item->delete();

        return back()->with('sukses', 'Sasaran PPEPP dihapus.');
    }

    public function tarikPeningkatan(Request $request, SpmiSiklus $siklus): RedirectResponse
    {
        $this->pastikanKelolaSpmi();

        $jumlah = 0;

        foreach ($siklus->items()->get() as $item) {
            $sumber = trim(implode(' ', array_filter([
                $item->tindakan_koreksi,
                $item->tindak_lanjut,
            ])));

            if ($sumber === '') {
                continue;
            }

            if (filled($item->rencana_peningkatan) && ! $request->boolean('timpa')) {
                continue;
            }

            $item->update(['rencana_peningkatan' => 'Tindak lanjut siklus berikutnya: '.$sumber]);
            $jumlah++;
        }

        if ($jumlah === 0) {
            return back()->with('gagal', 'Tidak ada tindakan pengendalian yang dapat ditarik menjadi rencana peningkatan.');
        }

        return redirect()->route('spmi.siklus.show', ['siklus' => $siklus, 'tahap' => 'peningkatan'])
            ->with('sukses', 'Rencana peningkatan ditarik dari pengendalian untuk '.$jumlah.' sasaran.');
    }

    public function pdf(SpmiSiklus $siklus, PdfService $pdf): Response
    {
        $this->pastikanStafMutu();

        $siklus->load(['tahunAkademik', 'items.standar', 'items.indikator', 'items.pegawai', 'items.unitKerja', 'items.pengendalianPegawai']);

        return $pdf->render('spmi.siklus.pdf', [
            'siklus' => $siklus,
            'items' => $siklus->items,
        ], 'laporan-siklus-ppep-'.$siklus->id.'.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    private function dataValid(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'tahun_akademik_id' => ['nullable', 'integer', 'exists:tahun_akademik,id'],
            'periode' => ['required', 'string', 'max:50'],
            'status' => ['required', Rule::in(array_keys(SpmiSiklus::STATUS))],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'keterangan' => ['nullable', 'string', 'max:3000'],
        ], [], [
            'nama' => 'nama siklus',
            'periode' => 'periode',
            'tahun_akademik_id' => 'tahun akademik',
        ]);
    }
}
