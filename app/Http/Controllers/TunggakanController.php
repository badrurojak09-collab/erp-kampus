<?php

namespace App\Http\Controllers;

use App\Http\Requests\OverrideBlokirRequest;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Tagihan;
use App\Services\KeuanganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class TunggakanController extends Controller
{
    public function index(Request $request): View
    {
        $pengguna = $request->user();
        abort_unless($pengguna->isAdminKeuangan() || $pengguna->isOperatorProdi(), 403);

        $prodiId = $pengguna->isOperatorProdi()
            ? $pengguna->prodi_id
            : ($request->integer('prodi_id') ?: null);

        $tagihan = Tagihan::query()
            ->belumLunas()
            ->when($prodiId, fn ($query, $prodi) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $prodi),
            ))
            ->with(['pembayaran', 'jenisTagihan', 'mahasiswa.prodi'])
            ->get();

        $perMahasiswa = $tagihan->groupBy('mahasiswa_id')->map(fn ($items) => [
            'total' => (float) $items->sum(fn (Tagihan $item) => $item->sisa()),
            'jumlah' => $items->count(),
        ]);

        $mahasiswa = Mahasiswa::query()
            ->whereIn('id', $perMahasiswa->keys())
            ->with(['prodi', 'blokirOverride.oleh'])
            ->orderBy('nama')
            ->get()
            ->map(fn (Mahasiswa $item) => [
                'mahasiswa' => $item,
                'total' => $perMahasiswa[$item->id]['total'],
                'jumlah' => $perMahasiswa[$item->id]['jumlah'],
                'blokir' => $perMahasiswa[$item->id]['total'] > 0 && $item->blokirOverride === null,
            ]);

        $halaman = max(1, (int) $request->query('page', 1));
        $daftar = new LengthAwarePaginator(
            $mahasiswa->forPage($halaman, 15)->values(),
            $mahasiswa->count(),
            15,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $perProdi = $tagihan
            ->groupBy(fn (Tagihan $item) => $item->mahasiswa?->prodi?->nama ?? 'Tanpa Prodi')
            ->map(fn ($items, $nama) => [
                'nama' => $nama,
                'total' => (float) $items->sum(fn (Tagihan $item) => $item->sisa()),
            ])
            ->sortByDesc('total')
            ->values();

        return view('keuangan.tunggakan.index', [
            'daftar' => $daftar,
            'perProdi' => $perProdi,
            'totalTunggakan' => (float) $tagihan->sum(fn (Tagihan $item) => $item->sisa()),
            'prodi' => Prodi::orderBy('nama')->get(),
            'prodiId' => $prodiId,
            'bolehOverride' => $pengguna->isAdminKeuangan(),
        ]);
    }

    public function override(OverrideBlokirRequest $request, Mahasiswa $mahasiswa, KeuanganService $keuangan): RedirectResponse
    {
        $keuangan->overrideBlokir($mahasiswa, $request->user(), $request->validated()['alasan']);

        return back()->with('sukses', 'Blokir KRS untuk '.$mahasiswa->nama.' di-override dengan alasan tercatat.');
    }

    public function hapusOverride(Mahasiswa $mahasiswa, KeuanganService $keuangan): RedirectResponse
    {
        abort_unless(request()->user()->isAdminKeuangan(), 403);

        $keuangan->batalkanOverride($mahasiswa);

        return back()->with('sukses', 'Override blokir KRS dihapus. Blokir otomatis berlaku kembali.');
    }
}
