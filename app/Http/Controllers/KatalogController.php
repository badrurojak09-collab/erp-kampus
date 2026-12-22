<?php

namespace App\Http\Controllers;

use App\Models\AnggotaPerpustakaan;
use App\Models\Buku;
use App\Models\EksemplarBuku;
use App\Models\KategoriBuku;
use App\Models\Peminjaman;
use App\Models\PengaturanPerpustakaan;
use App\Models\ReservasiPerpustakaan;
use App\Services\PerpustakaanService;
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

    public function show(Request $request, Buku $buku): View
    {
        $this->authorize('view', $buku);

        $buku->load(['kategoriBuku', 'eksemplar' => fn ($query) => $query->orderBy('kode_inventaris')]);

        $anggota = AnggotaPerpustakaan::untukPengguna($request->user());
        $jumlahAntrean = ReservasiPerpustakaan::query()->where('buku_id', $buku->id)->aktif()->count();
        $reservasiSaya = $anggota !== null
            ? ReservasiPerpustakaan::query()->where('buku_id', $buku->id)->where('anggota_id', $anggota->id)->aktif()->first()
            : null;
        $sedangMeminjam = $anggota !== null
            ? Peminjaman::query()->where('buku_id', $buku->id)->where('anggota_id', $anggota->id)->where('status', 'dipinjam')->exists()
            : false;

        return view('perpustakaan.katalog.show', [
            'buku' => $buku,
            'publik' => false,
            'kodeBerikutnya' => EksemplarBuku::kodeBerikutnya($buku),
            'jumlahAntrean' => $jumlahAntrean,
            'reservasiSaya' => $reservasiSaya,
            'sedangMeminjam' => $sedangMeminjam,
            'anggotaLogin' => $anggota,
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
            'jumlahAntrean' => ReservasiPerpustakaan::query()->where('buku_id', $buku->id)->aktif()->count(),
            'reservasiSaya' => null,
            'sedangMeminjam' => false,
            'anggotaLogin' => null,
        ]);
    }

    public function pinjamanSaya(Request $request, PerpustakaanService $service): View
    {
        $this->authorize('viewAny', Peminjaman::class);

        $anggota = AnggotaPerpustakaan::untukPengguna($request->user());
        $anggota?->load(['mahasiswa.prodi', 'dosen.prodi', 'pegawai.unitKerja']);

        if ($anggota !== null) {
            $service->buatNotifikasiJatuhTempo($anggota);
        }

        $peminjaman = Peminjaman::query()
            ->with(['buku', 'eksemplar', 'pembayaranDenda'])
            ->when($anggota === null, fn ($query) => $query->whereRaw('1 = 0'))
            ->when($anggota !== null, fn ($query) => $query->where('anggota_id', $anggota->id))
            ->orderByDesc('tanggal_pinjam')
            ->orderByDesc('id')
            ->paginate(15);

        $reservasi = $anggota !== null
            ? ReservasiPerpustakaan::query()
                ->with(['buku', 'eksemplar'])
                ->where('anggota_id', $anggota->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(20)
                ->get()
            : collect();

        $pembayaranDenda = $anggota !== null
            ? $anggota->pembayaranDenda()
                ->with('peminjaman.buku')
                ->orderByDesc('tanggal_bayar')
                ->orderByDesc('id')
                ->limit(20)
                ->get()
            : collect();

        return view('perpustakaan.pinjaman-saya.index', [
            'peminjaman' => $peminjaman,
            'anggota' => $anggota,
            'pengaturan' => PengaturanPerpustakaan::aktif(),
            'reservasi' => $reservasi,
            'pembayaranDenda' => $pembayaranDenda,
            'totalDendaBelumLunas' => $anggota?->totalDendaBelumLunas() ?? 0.0,
            'notifikasiBelumDibaca' => $anggota?->jumlahNotifikasiBelumDibaca() ?? 0,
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
