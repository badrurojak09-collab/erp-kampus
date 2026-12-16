<?php

namespace App\Http\Controllers;

use App\Models\AkreditasiProdi;
use App\Models\Prodi;
use App\Models\SpmiDokumen;
use Illuminate\View\View;

class SpmiController extends Controller
{
    public function index(): View
    {
        $dokumen = SpmiDokumen::with(['prodi', 'akreditasiProdi'])
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get();

        return view('spmi.index', [
            'dokumen' => $dokumen,
            'ringkasan' => [
                'dokumen' => $dokumen->count(),
                'berlaku' => $dokumen->where('status', 'berlaku')->count(),
                'prodi' => Prodi::count(),
                'akreditasi' => AkreditasiProdi::count(),
            ],
        ]);
    }
}
