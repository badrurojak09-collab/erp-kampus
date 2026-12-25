<?php

namespace App\Http\Controllers;

use App\Http\Requests\BatalkanPembayaranRequest;
use App\Http\Requests\PembayaranRequest;
use App\Http\Requests\TolakPembayaranRequest;
use App\Models\Pembayaran;
use App\Models\Prodi;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\PembayaranService;
use App\Services\UnggahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Pembayaran::class);

        $status = $request->input('status', 'menunggu');
        $prodiId = $request->user()->isOperatorProdi()
            ? $request->user()->prodi_id
            : ($request->integer('prodi_id') ?: null);

        $pembayaran = Pembayaran::query()
            ->with(['tagihan.mahasiswa.prodi', 'tagihan.jenisTagihan', 'verifikator', 'kuitansi'])
            ->when($status !== 'semua', fn ($query) => $query->where('status', $status))
            ->when($prodiId, fn ($query, $prodi) => $query->whereHas(
                'tagihan.mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $prodi),
            ))
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('keuangan.pembayaran.index', [
            'pembayaran' => $pembayaran,
            'status' => $status,
            'prodi' => Prodi::orderBy('nama')->get(),
            'prodiId' => $prodiId,
            'menunggu' => Pembayaran::where('status', 'menunggu')->count(),
            'menungguQris' => Pembayaran::where('metode', 'qris')->where('status', 'menunggu')->count(),
        ]);
    }

    public function qris(Request $request): View
    {
        $this->authorize('viewAny', Pembayaran::class);

        $pembayaran = Pembayaran::query()
            ->with(['tagihan.mahasiswa.prodi', 'tagihan.jenisTagihan', 'verifikator', 'kuitansi'])
            ->where('metode', 'qris')
            ->where('status', 'menunggu')
            ->orderByDesc('id')
            ->paginate(15);

        return view('keuangan.pembayaran.qris', compact('pembayaran'));
    }

    public function store(PembayaranRequest $request, Tagihan $tagihan, PembayaranService $service): RedirectResponse
    {
        $this->authorize('create', Pembayaran::class);

        $pembayaran = $service->catat($tagihan, $request->validated());

        if ($request->hasFile('bukti')) {
            $hasil = app(UnggahanService::class)->simpan($request->file('bukti'), 'pembayaran/bukti', now()->year);
            $pembayaran->update([
                'bukti_bayar' => $hasil['driver'] === 'lokal' ? $hasil['path'] : null,
                'bukti_bayar_drive_id' => $hasil['drive_id'],
                'bukti_bayar_penyimpanan' => $hasil['driver'],
            ]);
        }

        return redirect()
            ->route('keuangan.tagihan.show', $tagihan)
            ->with('sukses', 'Pembayaran dicatat dan menunggu verifikasi admin keuangan.');
    }

    public function verifikasi(Pembayaran $pembayaran, PembayaranService $service): RedirectResponse
    {
        $this->authorize('verifikasi', Pembayaran::class);

        $service->verifikasi($pembayaran, request()->user());

        return back()->with('sukses', 'Pembayaran terverifikasi. Kuitansi '.$pembayaran->fresh()->kuitansi?->nomor.' dibuat dan jurnal tercatat.');
    }

    public function tolak(TolakPembayaranRequest $request, Pembayaran $pembayaran, PembayaranService $service): RedirectResponse
    {
        $this->authorize('tolak', Pembayaran::class);

        /** @var User $user */
        $user = $request->user();
        $service->tolak($pembayaran, $user, $request->validated()['catatan']);

        return back()->with('sukses', 'Pembayaran ditolak.');
    }

    public function batalkan(BatalkanPembayaranRequest $request, Pembayaran $pembayaran, PembayaranService $service): RedirectResponse
    {
        $this->authorize('verifikasi', Pembayaran::class);

        /** @var User $user */
        $user = $request->user();
        $service->batalkan($pembayaran, $user, $request->validated()['catatan']);

        return back()->with('sukses', 'Pembayaran dibatalkan dan jurnal pembalik dibuat.');
    }
}
