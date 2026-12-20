<?php

namespace App\Http\Controllers;

use App\Http\Requests\YudisiumPutusanRequest;
use App\Http\Requests\YudisiumRequest;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\Yudisium;
use App\Services\PdfService;
use App\Services\QrCodeService;
use App\Services\YudisiumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class YudisiumController extends Controller
{
    public function index(Request $request, YudisiumService $service): View
    {
        $this->authorize('viewAny', Yudisium::class);

        $pengguna = $request->user();

        $daftar = Yudisium::query()
            ->with(['mahasiswa.prodi', 'tahunAkademik', 'pemroses'])
            ->when($pengguna->isMahasiswa(), fn ($query) => $query->where('mahasiswa_id', $pengguna->mahasiswa_id ?? 0))
            ->when($pengguna->isOperatorProdi(), fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $pengguna->prodi_id ?? 0),
            ))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('tahun_akademik_id'), fn ($query) => $query->where('tahun_akademik_id', $request->integer('tahun_akademik_id')))
            ->when($request->filled('prodi_id'), fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $request->integer('prodi_id')),
            ))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $checklist = null;
        $mahasiswa = null;

        if ($pengguna->isMahasiswa()) {
            $mahasiswa = $pengguna->mahasiswa?->load('prodi');
            if ($mahasiswa !== null) {
                $checklist = $service->validasi($mahasiswa);
            }
        }

        return view('yudisium.index', [
            'daftar' => $daftar,
            'checklist' => $checklist,
            'mahasiswa' => $mahasiswa,
            'tahunAkademik' => TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->get(),
            'tahunAktifId' => TahunAkademik::aktif()->value('id'),
            'prodi' => $pengguna->isOperatorProdi() ? collect() : Prodi::orderBy('nama')->get(),
            'statusTerpilih' => $request->query('status'),
            'tahunTerpilih' => $request->query('tahun_akademik_id'),
            'prodiTerpilih' => $request->query('prodi_id'),
        ]);
    }

    public function store(YudisiumRequest $request, YudisiumService $service): RedirectResponse
    {
        $this->authorize('create', Yudisium::class);

        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        $data = $request->validated();
        $data['file_syarat'] = $request->file('file_syarat');

        $service->ajukan($mahasiswa, $request->user(), $data);

        return redirect()->route('yudisium.index')->with('sukses', 'Pengajuan yudisium dikirim dan menunggu validasi admin akademik.');
    }

    public function show(Yudisium $yudisium, YudisiumService $service): View
    {
        $this->authorize('view', $yudisium);

        $yudisium->load(['mahasiswa.prodi.fakultas', 'tahunAkademik', 'pemroses']);

        return view('yudisium.show', [
            'yudisium' => $yudisium,
            'checklist' => $yudisium->mahasiswa ? $service->validasi($yudisium->mahasiswa) : ['lulus' => false, 'items' => []],
        ]);
    }

    public function putuskan(YudisiumPutusanRequest $request, Yudisium $yudisium, YudisiumService $service): RedirectResponse
    {
        $this->authorize('kelola', $yudisium);

        $service->putuskan($yudisium, $request->user(), $request->validated());

        return back()->with('sukses', 'Keputusan yudisium disimpan.');
    }

    public function validasiMassal(Request $request, YudisiumService $service): RedirectResponse
    {
        $this->authorize('validasiMassal', Yudisium::class);

        $hasil = $service->validasiMassal($request->user());

        return back()->with('sukses', 'Validasi massal selesai: '.$hasil['valid'].' valid, '.$hasil['tidak_valid'].' tidak valid.');
    }

    public function cetakSurat(Yudisium $yudisium, QrCodeService $qr, YudisiumService $service, PdfService $pdf): Response
    {
        return $this->render($yudisium, $qr, $service, $pdf, 'yudisium.surat-keterangan', 'surat-keterangan-lulus', false);
    }

    public function pdfSurat(Yudisium $yudisium, QrCodeService $qr, YudisiumService $service, PdfService $pdf): Response
    {
        return $this->render($yudisium, $qr, $service, $pdf, 'yudisium.surat-keterangan', 'surat-keterangan-lulus', true);
    }

    public function cetakBeritaAcara(Yudisium $yudisium, QrCodeService $qr, YudisiumService $service, PdfService $pdf): Response
    {
        return $this->render($yudisium, $qr, $service, $pdf, 'yudisium.berita-acara', 'berita-acara-yudisium', false);
    }

    public function pdfBeritaAcara(Yudisium $yudisium, QrCodeService $qr, YudisiumService $service, PdfService $pdf): Response
    {
        return $this->render($yudisium, $qr, $service, $pdf, 'yudisium.berita-acara', 'berita-acara-yudisium', true);
    }

    public function cetakTranskrip(Yudisium $yudisium, QrCodeService $qr, YudisiumService $service, PdfService $pdf): Response
    {
        return $this->render($yudisium, $qr, $service, $pdf, 'yudisium.transkrip', 'transkrip-final', false);
    }

    public function pdfTranskrip(Yudisium $yudisium, QrCodeService $qr, YudisiumService $service, PdfService $pdf): Response
    {
        return $this->render($yudisium, $qr, $service, $pdf, 'yudisium.transkrip', 'transkrip-final', true);
    }

    public function verifikasi(string $token): View
    {
        $yudisium = Yudisium::with(['mahasiswa.prodi', 'tahunAkademik'])
            ->where('token_verifikasi', $token)
            ->firstOrFail();

        return view('yudisium.verifikasi', [
            'yudisium' => $yudisium,
            'valid' => $yudisium->status === 'lulus_yudisium',
        ]);
    }

    private function render(Yudisium $yudisium, QrCodeService $qr, YudisiumService $service, PdfService $pdf, string $view, string $awalan, bool $unduh): Response
    {
        $this->authorize('cetak', $yudisium);

        $yudisium->load('mahasiswa');
        $nama = $awalan.'-'.($yudisium->mahasiswa?->nim ?? $yudisium->id).'.pdf';

        return $pdf->render($view, $service->dataCetak($yudisium, $qr), $nama, $unduh);
    }
}
