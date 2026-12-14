<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $statistik = [
            'mahasiswa_aktif' => Mahasiswa::aktif()->count(),
            'dosen' => Dosen::aktif()->count(),
            'prodi' => Prodi::count(),
            'mata_kuliah' => MataKuliah::count(),
        ];

        $mahasiswaTerbaru = Mahasiswa::with('prodi')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('dashboard', [
            'statistik' => $statistik,
            'mahasiswaTerbaru' => $mahasiswaTerbaru,
            'tahunAkademikAktif' => TahunAkademik::aktif()->first(),
        ]);
    }
}
