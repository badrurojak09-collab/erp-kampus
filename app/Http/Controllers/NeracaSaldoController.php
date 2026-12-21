<?php

namespace App\Http\Controllers;

use App\Models\Jurnal;
use App\Services\JurnalService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class NeracaSaldoController extends Controller
{
    public function index(Request $request, JurnalService $jurnal): View
    {
        $this->authorize('viewAny', Jurnal::class);

        $tanggal = $this->tanggal($request);

        return view('keuangan.neraca.index', [
            'tanggal' => $tanggal,
            'neraca' => $jurnal->neracaSaldo($tanggal),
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

    private function renderPdf(Request $request, JurnalService $jurnal, PdfService $pdf, bool $unduh): Response
    {
        $this->authorize('viewAny', Jurnal::class);
        $tanggal = $this->tanggal($request);

        return $pdf->render('keuangan.neraca.cetak', [
            'tanggal' => $tanggal,
            'neraca' => $jurnal->neracaSaldo($tanggal),
        ], 'neraca-saldo-'.$tanggal.'.pdf', $unduh);
    }

    private function tanggal(Request $request): string
    {
        $data = $request->validate(['tanggal' => ['nullable', 'date']]);

        return Carbon::parse($data['tanggal'] ?? now()->toDateString())->toDateString();
    }
}
