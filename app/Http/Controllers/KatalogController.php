<?php

namespace App\Http\Controllers;

use App\Models\AnggotaPerpustakaan;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\PengaturanPerpustakaan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KatalogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Buku::class);

        $buku = Buku::query()
            ->cari($request->query('q'), ['judul', 'pengarang', 'isbn'])
            ->when($request->filled('kategori'), fn ($query) => $query->where('kategori', $request->query('kategori')))
            ->orderBy('judul')
            ->paginate(12)
            ->withQueryString();

        return view('perpustakaan.katalog.index', [
            'buku' => $buku,
            'kategori' => Buku::query()->whereNotNull('kategori')->distinct()->orderBy('kategori')->pluck('kategori'),
            'filter' => [
                'q' => $request->query('q'),
                'kategori' => $request->query('kategori'),
            ],
        ]);
    }

    public function pinjamanSaya(Request $request): View
    {
        $this->authorize('viewAny', Peminjaman::class);

        $anggota = AnggotaPerpustakaan::untukPengguna($request->user());

        $peminjaman = Peminjaman::query()
            ->with('buku')
            ->when($anggota === null, fn ($query) => $query->whereRaw('1 = 0'))
            ->when($anggota !== null, fn ($query) => $query->where('anggota_id', $anggota->id))
            ->orderByDesc('tanggal_pinjam')
            ->paginate(15);

        return view('perpustakaan.pinjaman-saya.index', [
            'peminjaman' => $peminjaman,
            'anggota' => $anggota,
            'pengaturan' => PengaturanPerpustakaan::aktif(),
        ]);
    }
}
