<?php

namespace App\Http\Controllers;

use App\Models\AnggotaPerpustakaan;
use App\Models\Buku;
use App\Models\ReservasiPerpustakaan;
use App\Services\PerpustakaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReservasiPerpustakaanController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('kelola', ReservasiPerpustakaan::class);

        $status = (string) $request->query('status', '');
        $kata = trim((string) $request->query('q', ''));

        $reservasi = ReservasiPerpustakaan::query()
            ->with(['buku', 'eksemplar', 'anggota.mahasiswa', 'anggota.dosen', 'anggota.pegawai', 'petugas'])
            ->when($status !== '' && array_key_exists($status, ReservasiPerpustakaan::STATUS), fn ($q) => $q->where('status', $status))
            ->when($kata !== '', function ($q) use ($kata): void {
                $q->where(function ($sub) use ($kata): void {
                    $sub->whereHas('buku', fn ($b) => $b->where('judul', 'like', '%'.$kata.'%'))
                        ->orWhereHas('anggota', fn ($a) => $a->where('nomor_anggota', 'like', '%'.$kata.'%'));
                });
            })
            ->orderByRaw("CASE status WHEN 'tersedia' THEN 1 WHEN 'menunggu' THEN 2 WHEN 'diambil' THEN 3 WHEN 'kedaluwarsa' THEN 4 ELSE 5 END")
            ->orderBy('tanggal_reservasi')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('perpustakaan.reservasi.index', [
            'reservasi' => $reservasi,
            'daftarAnggota' => AnggotaPerpustakaan::query()->aktif()->with(['mahasiswa', 'dosen', 'pegawai'])->orderBy('nomor_anggota')->get(),
            'daftarBukuHabis' => Buku::query()->habis()->orderBy('judul')->get(),
            'filter' => [
                'status' => $status,
                'q' => $kata,
            ],
        ]);
    }

    public function store(Request $request, PerpustakaanService $service): RedirectResponse
    {
        $this->authorize('kelola', ReservasiPerpustakaan::class);

        $data = $request->validate([
            'anggota_id' => ['required', 'exists:anggota_perpustakaan,id'],
            'buku_id' => ['required', 'exists:buku,id'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $anggota = AnggotaPerpustakaan::findOrFail($data['anggota_id']);
        $buku = Buku::findOrFail($data['buku_id']);

        $reservasi = $service->buatReservasi($anggota, $buku, $request->user(), $data['catatan'] ?? null);

        return back()->with('sukses', 'Reservasi dicatat pada antrean #'.$reservasi->urutan_antrean.'.');
    }

    public function storeSaya(Request $request, PerpustakaanService $service): RedirectResponse
    {
        $this->authorize('create', ReservasiPerpustakaan::class);

        $data = $request->validate([
            'buku_id' => ['required', 'exists:buku,id'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $anggota = AnggotaPerpustakaan::untukPengguna($request->user());
        if ($anggota === null) {
            return back()->with('gagal', 'Akun Anda belum terdaftar sebagai anggota perpustakaan.');
        }

        $buku = Buku::findOrFail($data['buku_id']);
        $reservasi = $service->buatReservasi($anggota, $buku, $request->user(), $data['catatan'] ?? null);

        return back()->with('sukses', 'Anda masuk antrean reservasi #'.$reservasi->urutan_antrean.' untuk buku "'.$buku->judul.'".');
    }

    public function ambil(Request $request, ReservasiPerpustakaan $reservasi, PerpustakaanService $service): RedirectResponse
    {
        $this->authorize('kelola', ReservasiPerpustakaan::class);

        $peminjaman = $service->ambilReservasi($reservasi, $request->user());

        return back()->with('sukses', 'Reservasi diproses menjadi peminjaman. Jatuh tempo '.$peminjaman->jatuh_tempo->format('d/m/Y').'.');
    }

    public function batal(Request $request, ReservasiPerpustakaan $reservasi, PerpustakaanService $service): RedirectResponse
    {
        $this->authorize('kelola', ReservasiPerpustakaan::class);

        $service->batalkanReservasi($reservasi, $request->user(), $request->input('catatan'));

        return back()->with('sukses', 'Reservasi dibatalkan.');
    }

    public function batalSaya(Request $request, ReservasiPerpustakaan $reservasi, PerpustakaanService $service): RedirectResponse
    {
        $this->authorize('cancel', $reservasi);

        $service->batalkanReservasi($reservasi, $request->user(), 'Dibatalkan oleh anggota.');

        return back()->with('sukses', 'Reservasi Anda telah dibatalkan.');
    }

    public function prosesKedaluwarsa(PerpustakaanService $service): RedirectResponse
    {
        $this->authorize('kelola', ReservasiPerpustakaan::class);

        $jumlah = $service->kedaluwarsakanReservasi();

        return back()->with('sukses', $jumlah.' reservasi kedaluwarsa telah diproses.');
    }
}
