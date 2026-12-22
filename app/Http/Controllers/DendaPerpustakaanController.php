<?php

namespace App\Http\Controllers;

use App\Models\AnggotaPerpustakaan;
use App\Models\PembayaranDendaPerpustakaan;
use App\Models\Peminjaman;
use App\Models\PengaturanPerpustakaan;
use App\Services\PerpustakaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DendaPerpustakaanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('proses', Peminjaman::class);

        $statusDenda = (string) $request->query('status', '');
        $kata = trim((string) $request->query('q', ''));

        $query = Peminjaman::query()
            ->berdenda()
            ->with([
                'buku',
                'eksemplar',
                'anggota.mahasiswa',
                'anggota.dosen',
                'anggota.pegawai',
                'pembayaranDenda.penerima',
                'petugasBebasDenda',
            ])
            ->when($statusDenda === 'belum_lunas', fn ($q) => $q->where('denda_dibebaskan', false)->whereColumn('denda_dibayar', '<', 'denda'))
            ->when($statusDenda === 'sebagian', fn ($q) => $q->where('denda_dibebaskan', false)->where('denda_dibayar', '>', 0)->whereColumn('denda_dibayar', '<', 'denda'))
            ->when($statusDenda === 'lunas', fn ($q) => $q->where('denda_dibebaskan', false)->whereColumn('denda_dibayar', '>=', 'denda'))
            ->when($statusDenda === 'dibebaskan', fn ($q) => $q->where('denda_dibebaskan', true))
            ->when($kata !== '', function ($q) use ($kata): void {
                $q->where(function ($sub) use ($kata): void {
                    $sub->whereHas('buku', fn ($b) => $b->where('judul', 'like', '%'.$kata.'%'))
                        ->orWhereHas('anggota', fn ($a) => $a->where('nomor_anggota', 'like', '%'.$kata.'%'));
                });
            })
            ->orderByDesc('tanggal_kembali')
            ->orderByDesc('id');

        $daftarDenda = $query->paginate(20)->withQueryString();

        $semuaBerdenda = Peminjaman::query()->berdenda()->get(['denda', 'denda_dibayar', 'denda_dibebaskan']);
        $totalBelumLunas = (float) $semuaBerdenda
            ->where('denda_dibebaskan', false)
            ->sum(fn (Peminjaman $p) => max(0, (float) $p->denda - (float) $p->denda_dibayar));
        $totalDibayar = (float) $semuaBerdenda->sum(fn (Peminjaman $p) => (float) $p->denda_dibayar);
        $totalDibebaskan = (float) $semuaBerdenda
            ->where('denda_dibebaskan', true)
            ->sum(fn (Peminjaman $p) => (float) $p->denda);

        $anggotaDiblokir = AnggotaPerpustakaan::query()
            ->diblokir()
            ->with(['mahasiswa', 'dosen', 'pegawai'])
            ->orderByDesc('diblokir_pada')
            ->orderBy('nomor_anggota')
            ->get();

        return view('perpustakaan.denda.index', [
            'daftarDenda' => $daftarDenda,
            'anggotaDiblokir' => $anggotaDiblokir,
            'pengaturan' => PengaturanPerpustakaan::aktif(),
            'ringkasan' => [
                'belum_lunas' => $totalBelumLunas,
                'dibayar' => $totalDibayar,
                'dibebaskan' => $totalDibebaskan,
                'diblokir' => $anggotaDiblokir->count(),
            ],
            'filter' => [
                'status' => $statusDenda,
                'q' => $kata,
            ],
        ]);
    }

    public function bayar(Request $request, Peminjaman $peminjaman, PerpustakaanService $service): RedirectResponse
    {
        $this->authorize('proses', Peminjaman::class);

        $data = $request->validate([
            'jumlah' => ['required', 'numeric', 'min:1'],
            'metode' => ['required', Rule::in(array_keys(PembayaranDendaPerpustakaan::METODE))],
            'tanggal_bayar' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $tanggal = ! empty($data['tanggal_bayar']) ? Carbon::parse($data['tanggal_bayar']) : now();
        $pembayaran = $service->bayarDenda(
            $peminjaman,
            $data['jumlah'],
            $data['metode'],
            $tanggal,
            $request->user(),
            $data['catatan'] ?? null,
        );

        return back()->with('sukses', 'Pembayaran denda Rp '.number_format((float) $pembayaran->jumlah, 0, ',', '.').' berhasil dicatat.');
    }

    public function bebaskan(Request $request, Peminjaman $peminjaman, PerpustakaanService $service): RedirectResponse
    {
        $this->authorize('proses', Peminjaman::class);

        $data = $request->validate([
            'alasan' => ['required', 'string', 'max:255'],
        ], [
            'alasan.required' => 'Alasan pembebasan denda wajib diisi.',
        ]);

        $service->bebaskanDenda($peminjaman, $data['alasan'], $request->user());

        return back()->with('sukses', 'Denda berhasil dibebaskan.');
    }
}
