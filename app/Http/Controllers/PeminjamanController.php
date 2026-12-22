<?php

namespace App\Http\Controllers;

use App\Http\Requests\PeminjamanRequest;
use App\Models\AnggotaPerpustakaan;
use App\Models\Buku;
use App\Models\EksemplarBuku;
use App\Models\Peminjaman;
use App\Models\PengaturanPerpustakaan;
use App\Models\PengaturanSistem;
use App\Services\PdfService;
use App\Services\PerpustakaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PeminjamanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Peminjaman::class);

        $peminjaman = Peminjaman::query()
            ->with([
                'buku',
                'eksemplar',
                'anggota.mahasiswa',
                'anggota.dosen',
                'anggota.pegawai',
                'petugas',
                'petugasPerpanjang',
                'petugasKembali',
            ])
            ->when($request->query('status') === 'aktif', fn ($query) => $query->where('status', 'dipinjam'))
            ->when($request->query('status') === 'terlambat', fn ($query) => $query->terlambat())
            ->when($request->query('status') === 'dikembalikan', fn ($query) => $query->where('status', 'dikembalikan'))
            ->when($request->filled('q'), function ($query) use ($request) {
                $kata = $request->query('q');
                $query->where(function ($sub) use ($kata) {
                    $sub->whereHas('buku', fn ($buku) => $buku->where('judul', 'like', '%'.$kata.'%'))
                        ->orWhereHas('eksemplar', fn ($eks) => $eks->where('kode_inventaris', 'like', '%'.$kata.'%'))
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

        $eksemplarTersedia = EksemplarBuku::query()
            ->tersedia()
            ->with('buku')
            ->orderBy('kode_inventaris')
            ->limit(200)
            ->get();

        return view('perpustakaan.peminjaman.create', [
            'anggota' => AnggotaPerpustakaan::query()
                ->aktif()
                ->with(['mahasiswa', 'dosen', 'pegawai'])
                ->orderBy('nomor_anggota')
                ->get(),
            'buku' => Buku::query()->tersedia()->orderBy('judul')->get(),
            'eksemplarTersedia' => $eksemplarTersedia,
            'pengaturan' => PengaturanPerpustakaan::aktif(),
        ]);
    }

    public function store(PeminjamanRequest $request, PerpustakaanService $service): RedirectResponse
    {
        $anggota = AnggotaPerpustakaan::findOrFail($request->integer('anggota_id'));
        $kodeInventaris = trim((string) $request->input('kode_inventaris', ''));
        $eksemplar = $request->filled('eksemplar_id')
            ? EksemplarBuku::findOrFail($request->integer('eksemplar_id'))
            : null;

        if ($request->filled('buku_id')) {
            $buku = Buku::findOrFail($request->integer('buku_id'));
        } elseif ($eksemplar !== null) {
            $buku = Buku::findOrFail($eksemplar->buku_id);
        } else {
            $ditemukan = EksemplarBuku::query()
                ->whereRaw('LOWER(kode_inventaris) = ?', [mb_strtolower($kodeInventaris)])
                ->first();

            if ($ditemukan === null) {
                return back()->withInput()->withErrors([
                    'kode_inventaris' => 'Kode inventaris "'.$kodeInventaris.'" tidak ditemukan.',
                ]);
            }

            $buku = Buku::findOrFail($ditemukan->buku_id);
        }

        $peminjaman = $service->pinjam(
            $anggota,
            $buku,
            null,
            $request->user(),
            $eksemplar,
            $kodeInventaris !== '' ? $kodeInventaris : null,
            $request->input('catatan'),
        );

        $infoEksemplar = $peminjaman->eksemplar?->kode_inventaris
            ? ' ('.$peminjaman->eksemplar->kode_inventaris.')'
            : '';

        return redirect()->route('perpustakaan.peminjaman.index')
            ->with('sukses', 'Peminjaman dicatat'.$infoEksemplar.'. Jatuh tempo '.$peminjaman->jatuh_tempo->format('d/m/Y').'.');
    }

    public function kembalikan(Request $request, Peminjaman $peminjaman, PerpustakaanService $service): RedirectResponse
    {
        $this->authorize('proses', Peminjaman::class);

        $data = $request->validate([
            'kondisi_kembali' => ['nullable', Rule::in(array_keys(Peminjaman::KONDISI_KEMBALI))],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $kondisi = (string) ($data['kondisi_kembali'] ?? 'baik');
        $hasil = $service->kembalikan($peminjaman, null, $request->user(), $kondisi, $data['catatan'] ?? null);

        $pesan = 'Buku dikembalikan';
        if ($kondisi !== 'baik') {
            $pesan .= ' (kondisi: '.Peminjaman::KONDISI_KEMBALI[$kondisi].')';
        }
        $pesan .= '.';

        if ((float) $hasil->denda > 0) {
            $pesan .= ' Denda Rp '.number_format((float) $hasil->denda, 0, ',', '.').'.';
        }

        return back()->with('sukses', $pesan);
    }

    public function perpanjang(Request $request, Peminjaman $peminjaman, PerpustakaanService $service): RedirectResponse
    {
        $this->authorize('proses', Peminjaman::class);

        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $hasil = $service->perpanjang($peminjaman, $request->user(), $data['catatan'] ?? null);

        return back()->with('sukses', 'Peminjaman diperpanjang. Jatuh tempo baru '.$hasil->jatuh_tempo->format('d/m/Y').' (perpanjangan ke-'.$hasil->jumlah_perpanjangan.').');
    }

    /**
     * Cetak/unduh PDF bukti peminjaman atau bukti pengembalian per transaksi.
     * Rute yang sama melayani mode inline (default) dan unduh (?unduh=1) agar hasil PDF identik.
     */
    public function bukti(Request $request, Peminjaman $peminjaman, PdfService $pdf): Response
    {
        $peminjaman->loadMissing('anggota');
        $this->authorize('view', $peminjaman);

        $jenisDiminta = strtolower(trim((string) $request->query('jenis', '')));

        if ($jenisDiminta === '') {
            $jenis = $peminjaman->status === 'dikembalikan' ? 'kembali' : 'pinjam';
        } elseif (in_array($jenisDiminta, ['pinjam', 'kembali'], true)) {
            $jenis = $jenisDiminta;
        } else {
            abort(404);
        }

        if ($jenis === 'kembali' && $peminjaman->status !== 'dikembalikan') {
            abort(422, 'Bukti pengembalian hanya tersedia untuk transaksi yang sudah dikembalikan.');
        }

        $peminjaman->load([
            'buku.kategoriBuku',
            'eksemplar',
            'anggota.mahasiswa.prodi',
            'anggota.dosen.prodi',
            'anggota.pegawai.unitKerja',
            'petugas',
            'petugasPerpanjang',
            'petugasKembali',
            'petugasBebasDenda',
            'pembayaranDenda.penerima',
        ]);

        $sistem = PengaturanSistem::aktif();
        $perpustakaan = $sistem->perpustakaanConfig();
        $pengaturan = PengaturanPerpustakaan::aktif();

        $tanggalBasis = $jenis === 'kembali'
            ? ($peminjaman->tanggal_kembali ?? $peminjaman->tanggal_pinjam ?? now())
            : ($peminjaman->tanggal_pinjam ?? now());
        $prefix = $jenis === 'kembali' ? 'BPK' : 'BPT';
        $nomorBukti = $prefix.'-'.$tanggalBasis->format('Y').'-'.str_pad((string) $peminjaman->id, 5, '0', STR_PAD_LEFT);
        $namaBerkas = 'bukti-'.($jenis === 'kembali' ? 'pengembalian' : 'peminjaman').'-'.strtolower($nomorBukti).'.pdf';

        return $pdf->render('perpustakaan.peminjaman.bukti', [
            'peminjaman' => $peminjaman,
            'jenisBukti' => $jenis,
            'nomorBukti' => $nomorBukti,
            'sistem' => $sistem,
            'perpustakaan' => $perpustakaan,
            'pengaturan' => $pengaturan,
        ], $namaBerkas, $request->boolean('unduh'));
    }
}
