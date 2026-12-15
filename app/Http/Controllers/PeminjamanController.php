<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeminjamanRequest;
use App\Models\AnggotaPerpustakaan;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\PengaturanPerpustakaan;
use App\Services\PerpustakaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PeminjamanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Peminjaman::class);

        $peminjaman = Peminjaman::query()
            ->with(['buku', 'anggota.mahasiswa', 'anggota.dosen', 'anggota.pegawai', 'petugas'])
            ->when($request->query('status') === 'aktif', fn ($query) => $query->where('status', 'dipinjam'))
            ->when($request->query('status') === 'terlambat', fn ($query) => $query->terlambat())
            ->when($request->query('status') === 'dikembalikan', fn ($query) => $query->where('status', 'dikembalikan'))
            ->when($request->filled('q'), function ($query) use ($request) {
                $kata = $request->query('q');
                $query->where(function ($sub) use ($kata) {
                    $sub->whereHas('buku', fn ($buku) => $buku->where('judul', 'like', '%'.$kata.'%'))
                        ->orWhereHas('anggota', fn ($anggota) => $anggota->where('nomor_anggota', 'like', '%'.$kata.'%'));
                });
            })
            ->orderByDesc('tanggal_pinjam')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('perpustakaan.peminjaman.index', [
            'peminjaman' => $peminjaman,
            'pengaturan' => PengaturanPerpustakaan::aktif(),
            'filter' => [
                'status' => $request->query('status'),
                'q' => $request->query('q'),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Peminjaman::class);

        return view('perpustakaan.peminjaman.create', [
            'anggota' => AnggotaPerpustakaan::query()
                ->aktif()
                ->with(['mahasiswa', 'dosen', 'pegawai'])
                ->orderBy('nomor_anggota')
                ->get(),
            'buku' => Buku::query()->tersedia()->orderBy('judul')->get(),
            'pengaturan' => PengaturanPerpustakaan::aktif(),
        ]);
    }

    public function store(PeminjamanRequest $request, PerpustakaanService $service): RedirectResponse
    {
        $anggota = AnggotaPerpustakaan::findOrFail($request->integer('anggota_id'));
        $buku = Buku::findOrFail($request->integer('buku_id'));

        $peminjaman = $service->pinjam($anggota, $buku, null, $request->user());

        return redirect()->route('perpustakaan.peminjaman.index')
            ->with('sukses', 'Peminjaman dicatat. Jatuh tempo '.$peminjaman->jatuh_tempo->format('d/m/Y').'.');
    }

    public function kembalikan(Request $request, Peminjaman $peminjaman, PerpustakaanService $service): RedirectResponse
    {
        $this->authorize('proses', Peminjaman::class);

        $hasil = $service->kembalikan($peminjaman, null, $request->user());

        $pesan = 'Buku dikembalikan.';
        if ((float) $hasil->denda > 0) {
            $pesan .= ' Denda Rp '.number_format((float) $hasil->denda, 0, ',', '.').'.';
        }

        return back()->with('sukses', $pesan);
    }
}
