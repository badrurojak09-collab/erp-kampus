<?php

namespace App\Http\Controllers;

use App\Http\Requests\PembayaranRequest;
use App\Http\Requests\TolakPembayaranRequest;
use App\Models\Pembayaran;
use App\Models\Prodi;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\PembayaranService;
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
        ]);
    }

    public function store(PembayaranRequest $request, Tagihan $tagihan, PembayaranService $service): RedirectResponse
    {
        $this->authorize('create', Pembayaran::class);

        $service->catat($tagihan, $request->validated());

        return redirect()
            ->route('keuangan.tagihan.show', $tagihan)
            ->with('sukses', 'Pembayaran dicatat dan menunggu verifikasi admin keuangan.');
    }

    public function verifikasi(Pembayaran $pembayaran, PembayaranService $service): RedirectResponse
    {
        $this->authorize('verifikasi', Pembayaran::class);

        $service->verifikasi($pembayaran, request()->user());

        return back()->with('sukses', 'Pembayaran terverifikasi. Kuitansi '.$pembayaran->fresh()->kuitansi?->nomor.' dibuat.');
    }

    public function tolak(TolakPembayaranRequest $request, Pembayaran $pembayaran, PembayaranService $service): RedirectResponse
    {
        $this->authorize('tolak', Pembayaran::class);

        /** @var User $user */
        $user = $request->user();
        $service->tolak($pembayaran, $user, $request->validated()['catatan']);

        return back()->with('sukses', 'Pembayaran ditolak.');
    }
}
