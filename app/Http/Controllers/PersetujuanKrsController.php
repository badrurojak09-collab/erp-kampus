<?php

namespace App\Http\Controllers;

use App\Http\Requests\TolakKrsRequest;
use App\Models\Krs;
use App\Services\KrsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersetujuanKrsController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Krs::class);

        $pengguna = $request->user();

        $daftarKrs = Krs::query()
            ->where('status', 'diajukan')
            ->when($pengguna->isDosen(), fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('dosen_wali_id', $pengguna->dosen_id),
            ))
            ->when($pengguna->isOperatorProdi(), fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $pengguna->prodi_id),
            ))
            ->when($pengguna->isAdminAkademik(), fn ($query) => $query)
            ->with(['mahasiswa.prodi', 'tahunAkademik'])
            ->withCount('items')
            ->withSum('items', 'sks')
            ->orderBy('diajukan_at')
            ->paginate(10);

        return view('siakad.krs.persetujuan', [
            'daftarKrs' => $daftarKrs,
        ]);
    }

    public function setujui(Request $request, Krs $krs, KrsService $krsService): RedirectResponse
    {
        $this->authorize('setujui', $krs);

        $krsService->setujui($krs, $request->user());

        return redirect()
            ->route('persetujuan-krs.index')
            ->with('sukses', 'KRS '.$krs->mahasiswa->nama.' berhasil disetujui.');
    }

    public function tolak(TolakKrsRequest $request, Krs $krs, KrsService $krsService): RedirectResponse
    {
        $this->authorize('setujui', $krs);

        $krsService->tolak($krs, $request->validated('alasan_penolakan'));

        return redirect()
            ->route('persetujuan-krs.index')
            ->with('sukses', 'KRS '.$krs->mahasiswa->nama.' ditolak dengan alasan yang dicatat.');
    }
}
