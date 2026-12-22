<?php

namespace App\Http\Controllers;

use App\Models\AnggotaPerpustakaan;
use App\Models\NotifikasiPerpustakaan;
use App\Services\PerpustakaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiPerpustakaanController extends Controller
{
    public function index(Request $request, PerpustakaanService $service): View
    {
        $user = $request->user();
        $isPengelola = $user->isPustakawan();
        $anggota = AnggotaPerpustakaan::untukPengguna($user);

        if ($anggota !== null) {
            $service->buatNotifikasiJatuhTempo($anggota);
        }

        $query = NotifikasiPerpustakaan::query()
            ->with(['anggota.mahasiswa', 'anggota.dosen', 'anggota.pegawai'])
            ->when(! $isPengelola && $anggota === null, fn ($q) => $q->whereRaw('1 = 0'))
            ->when(! $isPengelola && $anggota !== null, fn ($q) => $q->where('anggota_id', $anggota->id))
            ->when($request->query('filter') === 'belum', fn ($q) => $q->belumDibaca())
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $notifikasi = $query->paginate(20)->withQueryString();

        $jumlahBelumDibaca = NotifikasiPerpustakaan::query()
            ->belumDibaca()
            ->when(! $isPengelola && $anggota === null, fn ($q) => $q->whereRaw('1 = 0'))
            ->when(! $isPengelola && $anggota !== null, fn ($q) => $q->where('anggota_id', $anggota->id))
            ->count();

        return view('perpustakaan.notifikasi.index', [
            'notifikasi' => $notifikasi,
            'isPengelola' => $isPengelola,
            'anggota' => $anggota,
            'jumlahBelumDibaca' => $jumlahBelumDibaca,
            'filter' => (string) $request->query('filter', ''),
        ]);
    }

    public function tandaiDibaca(Request $request, NotifikasiPerpustakaan $notifikasi): RedirectResponse
    {
        $this->authorize('baca', $notifikasi);

        if ($notifikasi->dibaca_pada === null) {
            $notifikasi->update(['dibaca_pada' => now()]);
        }

        return back()->with('sukses', 'Notifikasi ditandai sudah dibaca.');
    }

    public function tandaiSemuaDibaca(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isPengelola = $user->isPustakawan();
        $anggota = AnggotaPerpustakaan::untukPengguna($user);

        if (! $isPengelola && $anggota === null) {
            return back();
        }

        NotifikasiPerpustakaan::query()
            ->belumDibaca()
            ->when(! $isPengelola && $anggota !== null, fn ($q) => $q->where('anggota_id', $anggota->id))
            ->update(['dibaca_pada' => now()]);

        return back()->with('sukses', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
