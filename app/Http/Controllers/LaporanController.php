<?php

namespace App\Http\Controllers;

use App\Models\JenisTagihan;
use App\Models\Prodi;
use App\Services\ExcelService;
use App\Services\KeuanganService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request, KeuanganService $keuangan): View
    {
        $filter = $this->filter($request);
        $laporan = $keuangan->laporan($filter);

        return view('keuangan.laporan.index', [
            'laporan' => $laporan,
            'filter' => $filter,
            'prodi' => Prodi::orderBy('nama')->get(),
            'jenisTagihan' => JenisTagihan::orderBy('nama')->get(),
            'bolehEkspor' => true,
        ]);
    }

    public function cetak(Request $request, KeuanganService $keuangan, PdfService $pdf): Response
    {
        $filter = $this->filter($request);
        $laporan = $keuangan->laporan($filter);

        return $pdf->render('keuangan.laporan.cetak', [
            'laporan' => $laporan,
            'filter' => $filter,
        ], 'laporan-keuangan-'.$laporan['dari']->format('Ymd').'-'.$laporan['sampai']->format('Ymd').'.pdf', false);
    }

    public function pdf(Request $request, KeuanganService $keuangan, PdfService $pdf): Response
    {
        $filter = $this->filter($request);
        $laporan = $keuangan->laporan($filter);

        return $pdf->render('keuangan.laporan.cetak', [
            'laporan' => $laporan,
            'filter' => $filter,
        ], 'laporan-keuangan-'.$laporan['dari']->format('Ymd').'-'.$laporan['sampai']->format('Ymd').'.pdf', true);
    }

    public function eksporXlsx(Request $request, KeuanganService $keuangan, ExcelService $excel): BinaryFileResponse
    {
        $filter = $this->filter($request);
        $laporan = $keuangan->laporan($filter);

        $baris = collect($laporan['pembayaran'])->map(fn ($bayar) => [
            $bayar->tanggal_bayar->format('d/m/Y'),
            $bayar->kuitansi?->nomor ?? '-',
            $bayar->tagihan?->mahasiswa?->nim ?? '-',
            $bayar->tagihan?->mahasiswa?->nama ?? '-',
            $bayar->tagihan?->mahasiswa?->prodi?->nama ?? '-',
            $bayar->tagihan?->jenisTagihan?->nama ?? '-',
            $bayar->label_metode,
            (float) $bayar->nominal,
        ])->all();

        $baris[] = ['', '', '', '', '', '', 'Total', (float) $laporan['total_penerimaan']];

        return $excel->ekspor(
            'penerimaan-'.$laporan['dari']->format('Ymd').'-'.$laporan['sampai']->format('Ymd').'.xlsx',
            'Pembayaran',
            ['Tanggal', 'Nomor Kuitansi', 'NIM', 'Nama', 'Prodi', 'Jenis Tagihan', 'Metode', 'Nominal'],
            $baris,
            [0 => 12, 1 => 22, 2 => 16, 3 => 28, 4 => 28, 5 => 24, 6 => 14, 7 => 18],
            [7 => '#,##0.00'],
        );
    }

    public function eksporTunggakanXlsx(Request $request, KeuanganService $keuangan, ExcelService $excel): BinaryFileResponse
    {
        $filter = $this->filter($request);
        $laporan = $keuangan->laporan($filter);

        $baris = collect($laporan['tunggakan'])->map(fn ($tagihan) => [
            $tagihan->mahasiswa?->nim ?? '-',
            $tagihan->mahasiswa?->nama ?? '-',
            $tagihan->mahasiswa?->prodi?->nama ?? '-',
            $tagihan->jenisTagihan?->nama ?? '-',
            $tagihan->jatuh_tempo?->format('d/m/Y') ?? '-',
            (float) $tagihan->total(),
            (float) $tagihan->totalDibayar(),
            (float) $tagihan->sisa(),
        ])->all();

        $baris[] = ['', '', '', '', 'Total Tunggakan', '', '', (float) $laporan['total_tunggakan']];

        return $excel->ekspor(
            'tunggakan-'.$laporan['dari']->format('Ymd').'-'.$laporan['sampai']->format('Ymd').'.xlsx',
            'Tunggakan',
            ['NIM', 'Nama', 'Prodi', 'Jenis Tagihan', 'Jatuh Tempo', 'Total', 'Dibayar', 'Sisa'],
            $baris,
            [0 => 16, 1 => 28, 2 => 28, 3 => 24, 4 => 14, 5 => 16, 6 => 16, 7 => 16],
            [5 => '#,##0.00', 6 => '#,##0.00', 7 => '#,##0.00'],
        );
    }

    public function eksporPembayaranCsv(Request $request, KeuanganService $keuangan): StreamedResponse
    {
        return $this->eksporCsv($request, $keuangan);
    }

    public function eksporCsv(Request $request, KeuanganService $keuangan): StreamedResponse
    {
        $filter = $this->filter($request);
        $laporan = $keuangan->laporan($filter);

        return response()->streamDownload(function () use ($laporan) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, ['Tanggal', 'Nomor Kuitansi', 'NIM', 'Nama', 'Prodi', 'Jenis Tagihan', 'Metode', 'Nominal'], ';');

            foreach ($laporan['pembayaran'] as $bayar) {
                fputcsv($keluaran, [
                    $bayar->tanggal_bayar->format('d/m/Y'),
                    $bayar->kuitansi?->nomor ?? '-',
                    $bayar->tagihan?->mahasiswa?->nim,
                    $bayar->tagihan?->mahasiswa?->nama,
                    $bayar->tagihan?->mahasiswa?->prodi?->nama,
                    $bayar->tagihan?->jenisTagihan?->nama,
                    $bayar->label_metode,
                    number_format((float) $bayar->nominal, 2, ',', '.'),
                ], ';');
            }

            fputcsv($keluaran, ['', '', '', '', '', '', 'Total', number_format($laporan['total_penerimaan'], 2, ',', '.')], ';');
            fclose($keluaran);
        }, 'penerimaan-'.$laporan['dari']->format('Ymd').'-'.$laporan['sampai']->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function eksporTunggakanCsv(Request $request, KeuanganService $keuangan): StreamedResponse
    {
        $filter = $this->filter($request);
        $laporan = $keuangan->laporan($filter);

        return response()->streamDownload(function () use ($laporan) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, ['NIM', 'Nama', 'Prodi', 'Jenis Tagihan', 'Jatuh Tempo', 'Total', 'Dibayar', 'Sisa'], ';');

            foreach ($laporan['tunggakan'] as $tagihan) {
                fputcsv($keluaran, [
                    $tagihan->mahasiswa?->nim,
                    $tagihan->mahasiswa?->nama,
                    $tagihan->mahasiswa?->prodi?->nama,
                    $tagihan->jenisTagihan?->nama,
                    $tagihan->jatuh_tempo?->format('d/m/Y'),
                    number_format($tagihan->total(), 2, ',', '.'),
                    number_format($tagihan->totalDibayar(), 2, ',', '.'),
                    number_format($tagihan->sisa(), 2, ',', '.'),
                ], ';');
            }

            fputcsv($keluaran, ['', '', '', '', 'Total Tunggakan', '', '', number_format($laporan['total_tunggakan'], 2, ',', '.')], ';');
            fclose($keluaran);
        }, 'tunggakan-'.$laporan['dari']->format('Ymd').'-'.$laporan['sampai']->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{dari:string, sampai:string, prodi_id:int|null, jenis_tagihan_id:int|null}
     */
    private function filter(Request $request): array
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'prodi_id' => ['nullable', 'exists:prodi,id'],
            'jenis_tagihan_id' => ['nullable', 'exists:jenis_tagihan,id'],
        ]);

        $pengguna = $request->user();

        $prodiId = $pengguna->isOperatorProdi()
            ? $pengguna->prodi_id
            : (isset($data['prodi_id']) ? (int) $data['prodi_id'] : null);

        return [
            'dari' => $data['dari'] ?? Carbon::now()->startOfYear()->toDateString(),
            'sampai' => $data['sampai'] ?? Carbon::now()->toDateString(),
            'prodi_id' => $prodiId,
            'jenis_tagihan_id' => isset($data['jenis_tagihan_id']) ? (int) $data['jenis_tagihan_id'] : null,
        ];
    }
}
