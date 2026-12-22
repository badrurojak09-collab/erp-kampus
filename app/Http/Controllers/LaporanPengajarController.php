<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\LaporanPengajarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LaporanPengajarController extends Controller
{
    protected $service;

    public function __construct()
    {
        $this->service = new LaporanPengajarService();
    }

    public function index(Request $request)
    {
        $filters = $this->service->normalisasiFilter($request);

        $laporan = $this->service->laporantDosen($filters);

        $title = 'Laporan Pengajaran Dosen';

        return view('laporan-pengajar.index', compact('laporan', 'filters', 'title'));
    }

    public function saya(Request $request)
    {
        $filters = $this->service->normalisasiFilter($request);

        // Auto-set dosen_id to the current logged-in user's dosen record
        $user = auth()->user();
        if ($user && $user->isDosen() && !$filters['dosen_id']) {
            $dosen = $user->dosen; // Assuming User has relationship to Dosen
            if ($dosen) {
                $filters['dosen_id'] = $dosen->id;
            }
        }

        $laporan = $this->service->laporantDosen($filters);

        $title = 'Laporan Pengajaran Saya';

        return view('laporan-pengajar.saya', compact('laporan', 'filters', 'title'));
    }

    public function eksporXlsx(Request $request)
    {
        $filters = $this->service->normalisasiFilter($request);

        $laporan = $this->service->laporantDosen($filters);

        $bagian = $filters['bagian'] ?? 'pengajaran';

        return response()->download(
            storage_path('app/laporan/' . $this->service->namaBerkas($filters)),
            basename($this->service->namaBerkas($filters)),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function eksporCsv(Request $request)
    {
        $filters = $this->service->normalisasiFilter($request);

        $laporan = $this->service->laporantDosen($filters);

        $bagian = $filters['bagian'] ?? 'pengajaran';

        $filename = str_replace('.xlsx', '.csv', $this->service->namaBerkas($filters));

        $callback = function () use ($laporan, $filename) {
            $file = fopen('php://output', 'w');
            // Header
            fputcsv($file, ['Kategori', 'Value', 'Detail']);
            foreach ($laporan['data'] as $row) {
                fputcsv($file, [$row['kategori'] ?? '', $row['value'] ?? '', $row['detail'] ?? '']);
            }
            fclose($file);
        };

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        return response()->stream($callback, 200, $headers);
    }

    public function pdf(Request $request)
    {
        $filters = $this->service->normalisasiFilter($request);

        $laporan = $this->service->laporantDosen($filters);

        $bagian = $filters['bagian'] ?? 'pengajaran';

        return view('laporan-pengajar.pdf', compact('laporan', 'filters', 'bagian'));
    }
}