<?php

namespace App\Http\Controllers;

use App\Models\Kuitansi;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class KuitansiController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Kuitansi::class);

        $pengguna = $request->user();

        $kuitansi = Kuitansi::query()
            ->with(['pembayaran.tagihan.mahasiswa.prodi', 'pembayaran.tagihan.jenisTagihan'])
            ->when($pengguna->isMahasiswa(), fn ($query) => $query->whereHas(
                'pembayaran.tagihan',
                fn ($sub) => $sub->where('mahasiswa_id', $pengguna->mahasiswa_id),
            ))
            ->when($pengguna->isOperatorProdi(), fn ($query) => $query->whereHas(
                'pembayaran.tagihan.mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $pengguna->prodi_id),
            ))
            ->orderByDesc('tahun')
            ->orderByDesc('nomor_urut')
            ->paginate(15);

        return view('keuangan.kuitansi.index', compact('kuitansi'));
    }

    public function show(Kuitansi $kuitansi): View
    {
        $this->authorize('view', $kuitansi);

        $kuitansi->load(['pembayaran.tagihan.mahasiswa.prodi', 'pembayaran.tagihan.jenisTagihan', 'pembayaran.verifikator']);

        return view('keuangan.kuitansi.show', compact('kuitansi'));
    }

    public function cetak(Kuitansi $kuitansi, PdfService $pdf): Response
    {
        $this->authorize('view', $kuitansi);

        $kuitansi->load(['pembayaran.tagihan.mahasiswa.prodi', 'pembayaran.tagihan.jenisTagihan', 'pembayaran.verifikator']);

        return $pdf->render('keuangan.kuitansi.cetak', compact('kuitansi'), 'kuitansi-'.str_replace('/', '-', (string) $kuitansi->nomor).'.pdf', false);
    }

    public function pdf(Kuitansi $kuitansi, PdfService $pdf): Response
    {
        $this->authorize('view', $kuitansi);

        $kuitansi->load(['pembayaran.tagihan.mahasiswa.prodi', 'pembayaran.tagihan.jenisTagihan', 'pembayaran.verifikator']);

        return $pdf->render('keuangan.kuitansi.cetak', compact('kuitansi'), 'kuitansi-'.str_replace('/', '-', (string) $kuitansi->nomor).'.pdf', true);
    }
}
