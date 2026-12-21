<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateTagihanRequest;
use App\Models\JenisTagihan;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Tagihan;
use App\Models\TahunAkademik;
use App\Services\KeuanganService;
use App\Services\PdfService;
use App\Services\QrisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class TagihanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Tagihan::class);

        $daftarTahun = TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get();
        $tahunId = $request->integer('tahun_akademik_id') ?: TahunAkademik::aktif()->value('id');

        $prodiId = $request->user()->isOperatorProdi()
            ? $request->user()->prodi_id
            : ($request->integer('prodi_id') ?: null);

        $filter = [
            'tahun_akademik_id' => $tahunId,
            'prodi_id' => $prodiId,
            'status' => $request->input('status'),
            'q' => $request->input('q'),
        ];

        $tagihan = Tagihan::query()
            ->with(['mahasiswa.prodi', 'jenisTagihan', 'pembayaran'])
            ->when($tahunId, fn ($query, $tahun) => $query->where('tahun_akademik_id', $tahun))
            ->when($prodiId, fn ($query, $prodi) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $prodi),
            ))
            ->when($filter['status'], fn ($query, $status) => $query->where('status', $status))
            ->when($filter['q'], fn ($query, $cari) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('nim', 'like', '%'.$cari.'%')
                    ->orWhere('nama', 'like', '%'.$cari.'%'),
            ))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('keuangan.tagihan.index', [
            'tagihan' => $tagihan,
            'daftarTahun' => $daftarTahun,
            'prodi' => Prodi::orderBy('nama')->get(),
            'filter' => $filter,
            'ringkasan' => [
                'total' => (float) Tagihan::query()
                    ->when($tahunId, fn ($query, $tahun) => $query->where('tahun_akademik_id', $tahun))
                    ->when($prodiId, fn ($query, $prodi) => $query->whereHas(
                        'mahasiswa',
                        fn ($sub) => $sub->where('prodi_id', $prodi),
                    ))
                    ->sum('nominal'),
                'belum_lunas' => Tagihan::query()
                    ->belumLunas()
                    ->when($tahunId, fn ($query, $tahun) => $query->where('tahun_akademik_id', $tahun))
                    ->when($prodiId, fn ($query, $prodi) => $query->whereHas(
                        'mahasiswa',
                        fn ($sub) => $sub->where('prodi_id', $prodi),
                    ))
                    ->count(),
            ],
        ]);
    }

    public function generateForm(): View
    {
        $this->authorize('create', Tagihan::class);

        return view('keuangan.tagihan.generate', [
            'daftarTahun' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
            'jenisTagihan' => JenisTagihan::orderBy('nama')->get(),
            'prodi' => Prodi::orderBy('nama')->get(),
            'angkatan' => Mahasiswa::query()
                ->select('angkatan')
                ->distinct()
                ->orderByDesc('angkatan')
                ->pluck('angkatan'),
            'jatuhTempoBawaan' => now()->addDays((int) config('keuangan.jatuh_tempo_hari', 30))->toDateString(),
        ]);
    }

    public function generate(GenerateTagihanRequest $request, KeuanganService $keuangan): RedirectResponse
    {
        $data = $request->validated();

        $hasil = $keuangan->generateTagihan(
            TahunAkademik::findOrFail($data['tahun_akademik_id']),
            JenisTagihan::findOrFail($data['jenis_tagihan_id']),
            $data['prodi_id'] ?? null,
            isset($data['angkatan']) ? (int) $data['angkatan'] : null,
            Carbon::parse($data['jatuh_tempo']),
            $data['keterangan'] ?? null,
        );

        return redirect()
            ->route('keuangan.tagihan.index', ['tahun_akademik_id' => $data['tahun_akademik_id']])
            ->with('sukses', 'Tagihan dibuat: '.$hasil['dibuat'].'. Dilewati karena sudah ada: '.$hasil['dilewati'].'.');
    }

    public function show(Tagihan $tagihan): View
    {
        $this->authorize('view', $tagihan);

        $tagihan->load([
            'mahasiswa.prodi',
            'jenisTagihan',
            'tahunAkademik',
            'beasiswa',
            'pembayaran.verifikator',
            'pembayaran.kuitansi',
        ]);

        return view('keuangan.tagihan.show', [
            'tagihan' => $tagihan,
            'bolehKelola' => auth()->user()->isAdminKeuangan(),
            'qrisAktif' => app(QrisService::class)->aktif(),
        ]);
    }

    public function cetak(Tagihan $tagihan, PdfService $pdf): Response
    {
        return $this->renderInvoice($tagihan, $pdf, false);
    }

    public function pdf(Tagihan $tagihan, PdfService $pdf): Response
    {
        return $this->renderInvoice($tagihan, $pdf, true);
    }

    private function renderInvoice(Tagihan $tagihan, PdfService $pdf, bool $unduh): Response
    {
        $this->authorize('view', $tagihan);

        $tagihan->load(['mahasiswa.prodi', 'jenisTagihan', 'tahunAkademik', 'beasiswa', 'pembayaran']);

        return $pdf->render(
            'keuangan.tagihan.cetak',
            compact('tagihan'),
            'invoice-'.str_replace('/', '-', (string) $tagihan->nomor).'.pdf',
            $unduh,
        );
    }
}
