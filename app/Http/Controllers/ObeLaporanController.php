<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Services\ExcelService;
use App\Services\ObeService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ObeLaporanController extends Controller
{
    public function __construct(protected ObeService $service) {}

    public function index(Request $request): View
    {
        $prodiId = $request->input('prodi_id', $request->user()->prodi_id ?: Prodi::first()?->id);
        $prodi = Prodi::findOrFail($prodiId);
        $tahun = $request->filled('tahun_akademik_id') ? TahunAkademik::find($request->tahun_akademik_id) : TahunAkademik::aktif()->first();
        $data = $this->service->dataProdi($prodi, $tahun);

        return view('obe.laporan.index', ['prodi' => $prodi, 'tahun' => $tahun, 'daftarProdi' => Prodi::aktif()->orderBy('nama')->get(), 'daftarTahun' => TahunAkademik::orderByDesc('tahun')->get()] + $data);
    }

    public function pdf(Request $request, PdfService $pdf): Response
    {
        $prodi = Prodi::findOrFail($request->input('prodi_id'));
        $tahun = $request->filled('tahun_akademik_id') ? TahunAkademik::find($request->tahun_akademik_id) : TahunAkademik::aktif()->first();
        $data = $this->service->dataProdi($prodi, $tahun);

        return $pdf->render('obe.laporan.pdf', ['prodi' => $prodi, 'tahun' => $tahun] + $data, 'laporan-obe-'.$prodi->kode_prodi.'.pdf', false);
    }

    public function xlsx(Request $request, ExcelService $excel): BinaryFileResponse
    {
        $prodi = Prodi::findOrFail($request->input('prodi_id'));
        $tahun = $request->filled('tahun_akademik_id') ? TahunAkademik::find($request->tahun_akademik_id) : TahunAkademik::aktif()->first();
        $data = $this->service->dataProdi($prodi, $tahun);
        $header = ['CPL', 'Kategori', 'Nilai Rata-rata'];
        $baris = [];
        foreach ($data['cplList'] as $cpl) {
            $baris[] = [$cpl->kode, $cpl->kategori, $data['cplNilai'][$cpl->id]];
        }

        return $excel->ekspor('laporan-obe-'.$prodi->kode_prodi.'.xlsx', 'Laporan OBE', $header, $baris, [0 => 12, 1 => 24, 2 => 18]);
    }

    public function csv(Request $request)
    {
        $prodi = Prodi::findOrFail($request->input('prodi_id'));
        $tahun = $request->filled('tahun_akademik_id') ? TahunAkademik::find($request->tahun_akademik_id) : TahunAkademik::aktif()->first();
        $data = $this->service->dataProdi($prodi, $tahun);
        $callback = function () use ($data) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['CPL', 'Kategori', 'Nilai Rata-rata']);
            foreach ($data['cplList'] as $cpl) {
                fputcsv($h, [$cpl->kode, $cpl->kategori, $data['cplNilai'][$cpl->id]]);
            }
            fclose($h);
        };

        return response()->streamDownload($callback, 'laporan-obe.csv', ['Content-Type' => 'text/csv']);
    }
}
