<?php

namespace App\Http\Controllers;

use App\Models\Pengumuman;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengumumanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Pengumuman::class);

        $pengumuman = Pengumuman::query()
            ->untukPengguna($request->user())
            ->with(['prodi', 'fakultasTujuan', 'prodiTujuan', 'kelasTujuan.mataKuliah'])
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->paginate(10);

        return view('pengumuman.index', compact('pengumuman'));
    }

    public function show(Pengumuman $pengumuman): View
    {
        $this->authorize('view', $pengumuman);

        $pengumuman->load(['prodi', 'pembuat', 'fakultasTujuan', 'prodiTujuan', 'kelasTujuan.mataKuliah']);

        return view('pengumuman.show', compact('pengumuman'));
    }
}
