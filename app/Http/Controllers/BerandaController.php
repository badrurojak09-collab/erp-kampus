<?php

namespace App\Http\Controllers;

use App\Models\Fakultas;
use App\Models\PengaturanSistem;
use App\Models\Pengumuman;
use App\Models\Prodi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('beranda', [
            'sistem' => PengaturanSistem::aktif(),
            'prodi' => Prodi::with('fakultas')->orderBy('nama')->get(),
            'pengumuman' => Pengumuman::publik()
                ->orderByDesc('tanggal_mulai')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
            'adaFakultas' => Fakultas::ada(),
        ]);
    }
}
