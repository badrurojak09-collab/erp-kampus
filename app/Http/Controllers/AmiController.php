<?php

namespace App\Http\Controllers;

use App\Models\AkreditasiProdi;
use App\Models\AmiAudit;
use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use App\Models\Prodi;
use Illuminate\View\View;

class AmiController extends Controller
{
    public function index(): View
    {
        $this->pastikanStafMutu();

        // Data kegiatan audit lama (kompatibilitas Batch 2) tetap ditampilkan.
        $audit = AmiAudit::with(['prodi', 'akreditasiProdi'])
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get();

        $periode = AmiPeriode::with('tahunAkademik')
            ->withCount(['tugas', 'instrumen', 'temuan'])
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get();

        return view('ami.index', [
            'audit' => $audit,
            'periode' => $periode,
            'ringkasan' => [
                'audit' => $audit->count(),
                'selesai' => $audit->where('status', 'selesai')->count(),
                'prodi' => Prodi::count(),
                'akreditasi' => AkreditasiProdi::count(),
                'periode' => $periode->count(),
                'temuan_terbuka' => AmiTemuan::whereIn('status', ['terbuka', 'dalam_perbaikan'])->count(),
                'temuan_selesai' => AmiTemuan::where('status', 'selesai')->count(),
            ],
            'bisaKelola' => (bool) auth()->user()?->isAdminSpmi(),
        ]);
    }
}
