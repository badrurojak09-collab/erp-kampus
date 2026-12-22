<?php

namespace App\Http\Controllers;

use App\Models\AnggotaPerpustakaan;
use App\Models\Buku;
use App\Models\EksemplarBuku;
use App\Models\KategoriBuku;
use App\Models\Peminjaman;
use App\Models\PengaturanPerpustakaan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class KatalogController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Buku::class);

        return view('perpustakaan.katalog.index', $this->dataKatalog($request));
    }

    public function show(Buku $buku): View
    {
        $this->authorize('view', $buku);

        $buku->load(['kategoriBuku', 'eksemplar' => fn ($query) => $query->orderBy('kode_inventaris')]);

        return view('perpustakaan.katalog.show', [
            'buku' => $buku,
            'publik' => false,
            'kodeBerikutnya' => EksemplarBuku::kodeBerikutnya($buku),
        ]);
    }

    public function opacIndex(Request $request): View
    {
        return view('perpustakaan.katalog.opac', $this->dataKatalog($request));
    }

    public function opacShow(Buku $buku): View
    {
        $buku->load(['kategoriBuku', 'eksemplar' => fn ($query) => $query->orderBy('kode_inventaris')]);

        return view('perpustakaan.katalog.show', [
            'buku' => $buku,
            'publik' => true,
            'kodeBerikutnya' => EksemplarBuku::kodeBerikutnya($buku),
        ]);
    }

    public function pinjamanSaya(Request $request): View
    {
        $this->authorize('viewAny', Peminjaman::class);

        $anggota = AnggotaPerpustakaan::untukPengguna($request->user());
        $anggota?->load(['mahasiswa.prodi', 'dosen.prodi', 'pegawai.unitKerja']);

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

    /**
     * @return array{
     *     buku: LengthAwarePaginator,
     *     daftarKategori: Collection<int, KategoriBuku>,
     *     kategori: Collection<int, string>,
     *     filter: array{q: mixed, kategori: mixed, ketersediaan: mixed}
     * }
     */
    private function dataKatalog(Request $request): array
    {
        $kategoriFilter = (string) $request->query('kategori', '');

        $buku = Buku::query()
            ->with('kategoriBuku')
            ->cari($request->query('q'), ['judul', 'pengarang', 'isbn'])
            ->when($kategoriFilter !== '', function ($query) use ($kategoriFilter): void {
                if (ctype_digit($kategoriFilter)) {
                    $query->where('kategori_buku_id', (int) $kategoriFilter);
                } else {
                    $query->where(function ($q) use ($kategoriFilter): void {
                        $q->where('kategori', $kategoriFilter)
                            ->orWhereHas('kategoriBuku', fn ($kb) => $kb->where('nama', $kategoriFilter)->orWhere('kode', $kategoriFilter));
                    });
                }
            })
            ->when($request->query('ketersediaan') === 'tersedia', fn ($query) => $query->tersedia())
            ->when($request->query('ketersediaan') === 'habis', fn ($query) => $query->habis())
            ->orderBy('judul')
            ->paginate(12)
            ->withQueryString();

        return [
            'buku' => $buku,
            'daftarKategori' => KategoriBuku::query()->orderBy('kode')->orderBy('nama')->get(),
            'kategori' => Buku::query()->whereNotNull('kategori')->distinct()->orderBy('kategori')->pluck('kategori'),
            'filter' => [
                'q' => $request->query('q'),
                'kategori' => $request->query('kategori'),
                'ketersediaan' => $request->query('ketersediaan'),
            ],
        ];
    }
}
