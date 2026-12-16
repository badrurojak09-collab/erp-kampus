<?php

namespace App\Http\Controllers;

use App\Models\AkreditasiProdi;
use App\Models\AmiAudit;
use App\Models\Prodi;
use Illuminate\View\View;

class AmiController extends Controller
{
    public function index(): View
    {
        $audit = AmiAudit::with(['prodi', 'akreditasiProdi'])
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get();

        return view('ami.index', [
            'audit' => $audit,
            'ringkasan' => [
                'audit' => $audit->count(),
                'selesai' => $audit->where('status', 'selesai')->count(),
                'prodi' => Prodi::count(),
                'akreditasi' => AkreditasiProdi::count(),
            ],
        ]);
    }
}
