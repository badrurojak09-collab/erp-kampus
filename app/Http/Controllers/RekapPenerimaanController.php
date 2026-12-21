<?php

namespace App\Http\Controllers;

use App\Models\Jurnal;
use App\Services\ExcelService;
use App\Services\JurnalService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapPenerimaanController extends Controller
{
    public function index(Request $request, JurnalService $jurnal): View
    {
        $this->authorize('viewAny', Jurnal::class);
        $filter = $this->filter($request);

        return view('keuangan.rekap.index', [
            'filter' => $filter,
            'rekap' => $jurnal->rekapPenerimaan($filter['dari'], $filter['sampai']),
        ]);
    }

    public function cetak(Request $request, JurnalService $jurnal, PdfService $pdf): Response
    {
        return $this->renderPdf($request, $jurnal, $pdf, false);
    }

    public function pdf(Request $request, JurnalService $jurnal, PdfService $pdf): Response
    {
        return $this->renderPdf($request, $jurnal, $pdf, true);
    }

    public function csv(Request $request, JurnalService $jurnal): StreamedResponse
    {
        $this->authorize('viewAny', Jurnal::class);
        $filter = $this->filter($request);
        $rekap = $jurnal->rekapPenerimaan($filter['dari'], $filter['sampai']);

        return response()->streamDownload(function () use ($rekap) {
            $keluaran = fopen('php://output', 'w');
            fwrite($keluaran, "\xEF\xBB\xBF");
            fputcsv($keluaran, array_merge(['Jenis Tagihan'], $rekap['bulan'], ['Total']), ';');

            foreach ($rekap['jenis'] as $jenis) {
                $baris = [$jenis];
                foreach ($rekap['bulan'] as $bulan) {
                    $baris[] = number_format($rekap['matriks'][$jenis][$bulan] ?? 0, 2, ',', '.');
                }
                $baris[] = number_format($rekap['total_jenis'][$jenis] ?? 0, 2, ',', '.');
                fputcsv($keluaran, $baris, ';');
            }

            $total = ['Total'];
            foreach ($rekap['bulan'] as $bulan) {
                $total[] = number_format($rekap['total_bulan'][$bulan] ?? 0, 2, ',', '.');
            }
            $total[] = number_format($rekap['total'], 2, ',', '.');
            fputcsv($keluaran, $total, ';');
            fclose($keluaran);
        }, 'rekap-penerimaan-'.$rekap['dari'].'-'.$rekap['sampai'].'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function xlsx(Request $request, JurnalService $jurnal, ExcelService $excel): BinaryFileResponse
    {
        $this->authorize('viewAny', Jurnal::class);
        $filter = $this->filter($request);
        $rekap = $jurnal->rekapPenerimaan($filter['dari'], $filter['sampai']);

        $baris = [];
        foreach ($rekap['jenis'] as $jenis) {
            $data = [$jenis];
            foreach ($rekap['bulan'] as $bulan) {
                $data[] = (float) ($rekap['matriks'][$jenis][$bulan] ?? 0);
            }
            $data[] = (float) ($rekap['total_jenis'][$jenis] ?? 0);
            $baris[] = $data;
        }

        $total = ['Total'];
        foreach ($rekap['bulan'] as $bulan) {
            $total[] = (float) ($rekap['total_bulan'][$bulan] ?? 0);
        }
        $total[] = (float) $rekap['total'];
        $baris[] = $total;

        $header = array_merge(['Jenis Tagihan'], $rekap['bulan'], ['Total']);
        $format = [];
        foreach (array_keys($rekap['bulan']) as $i) {
            $format[$i + 1] = '#,##0.00';
        }
        $format[count($header) - 1] = '#,##0.00';

        return $excel->ekspor(
            'rekap-penerimaan-'.$rekap['dari'].'-'.$rekap['sampai'].'.xlsx',
            'Rekap Penerimaan',
            $header,
            $baris,
            array_fill_keys(range(0, count($header)), 16),
            $format,
        );
    }

    private function renderPdf(Request $request, JurnalService $jurnal, PdfService $pdf, bool $unduh): Response
    {
        $this->authorize('viewAny', Jurnal::class);
        $filter = $this->filter($request);

        return $pdf->render('keuangan.rekap.cetak', [
            'filter' => $filter,
            'rekap' => $jurnal->rekapPenerimaan($filter['dari'], $filter['sampai']),
        ], 'rekap-penerimaan-'.$filter['dari'].'-'.$filter['sampai'].'.pdf', $unduh);
    }

    /**
     * @return array{dari: string, sampai: string}
     */
    private function filter(Request $request): array
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        return [
            'dari' => Carbon::parse($data['dari'] ?? now()->startOfYear())->toDateString(),
            'sampai' => Carbon::parse($data['sampai'] ?? now()->toDateString())->toDateString(),
        ];
    }
}
