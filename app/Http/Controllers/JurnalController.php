<?php

namespace App\Http\Controllers;

use App\Models\AkunKeuangan;
use App\Models\Jurnal;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class JurnalController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Jurnal::class);

        $filter = $this->filter($request);

        $jurnal = Jurnal::query()
            ->with(['detail.akun', 'dibuatOleh'])
            ->when($filter['dari'], fn ($q, $dari) => $q->whereDate('tanggal', '>=', $dari))
            ->when($filter['sampai'], fn ($q, $sampai) => $q->whereDate('tanggal', '<=', $sampai))
            ->when($filter['akun_id'], fn ($q, $akunId) => $q->whereHas('detail', fn ($sub) => $sub->where('akun_id', $akunId)))
            ->when($filter['sumber'], fn ($q, $sumber) => $q->where('sumber', $sumber))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('keuangan.jurnal.index', [
            'jurnal' => $jurnal,
            'filter' => $filter,
            'akun' => AkunKeuangan::orderBy('kode')->get(),
            'sumber' => Jurnal::SUMBER,
        ]);
    }

    public function show(Jurnal $jurnal): View
    {
        $this->authorize('view', $jurnal);

        $jurnal->load(['detail.akun', 'dibuatOleh']);

        return view('keuangan.jurnal.show', [
            'jurnal' => $jurnal,
            'dibalikOleh' => Jurnal::where('dibalik_dari_id', $jurnal->id)->first(),
        ]);
    }

    public function cetak(Request $request, PdfService $pdf): Response
    {
        return $this->renderPdf($request, $pdf, false);
    }

    public function pdf(Request $request, PdfService $pdf): Response
    {
        return $this->renderPdf($request, $pdf, true);
    }

    private function renderPdf(Request $request, PdfService $pdf, bool $unduh): Response
    {
        $this->authorize('viewAny', Jurnal::class);
        $filter = $this->filter($request);

        $daftar = Jurnal::query()
            ->with(['detail.akun'])
            ->when($filter['dari'], fn ($q, $dari) => $q->whereDate('tanggal', '>=', $dari))
            ->when($filter['sampai'], fn ($q, $sampai) => $q->whereDate('tanggal', '<=', $sampai))
            ->when($filter['akun_id'], fn ($q, $akunId) => $q->whereHas('detail', fn ($sub) => $sub->where('akun_id', $akunId)))
            ->when($filter['sumber'], fn ($q, $sumber) => $q->where('sumber', $sumber))
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        return $pdf->render('keuangan.jurnal.cetak', [
            'daftar' => $daftar,
            'filter' => $filter,
            'akunTerpilih' => $filter['akun_id'] ? AkunKeuangan::find($filter['akun_id']) : null,
        ], 'jurnal-umum-'.now()->format('Ymd').'.pdf', $unduh);
    }

    /**
     * @return array{dari: string, sampai: string, akun_id: int|null, sumber: string|null}
     */
    private function filter(Request $request): array
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'akun_id' => ['nullable', 'integer', 'exists:akun_keuangan,id'],
            'sumber' => ['nullable', 'string', 'max:30'],
        ]);

        return [
            'dari' => $data['dari'] ?? Carbon::now()->startOfMonth()->toDateString(),
            'sampai' => $data['sampai'] ?? Carbon::now()->toDateString(),
            'akun_id' => isset($data['akun_id']) ? (int) $data['akun_id'] : null,
            'sumber' => $data['sumber'] ?? null,
        ];
    }
}
