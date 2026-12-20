<?php

namespace App\Http\Controllers;

use App\Models\RevisiNilai;
use App\Services\NilaiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RevisiNilaiController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', RevisiNilai::class);

        $pengguna = $request->user();

        $daftarRevisi = RevisiNilai::query()
            ->with(['nilai.mahasiswa', 'nilai.komponenNilai.kelas.mataKuliah.prodi', 'peminta', 'penyetuju'])
            ->when($pengguna->isOperatorProdi(), fn ($query) => $query->whereHas(
                'nilai.komponenNilai.kelas.mataKuliah',
                fn ($sub) => $sub->where('prodi_id', $pengguna->prodi_id),
            ))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->orderByRaw("case when status = 'diajukan' then 0 else 1 end")
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('siakad.revisi-nilai.index', [
            'daftarRevisi' => $daftarRevisi,
            'statusTerpilih' => $request->query('status'),
        ]);
    }

    public function setujui(Request $request, RevisiNilai $revisiNilai, NilaiService $service): RedirectResponse
    {
        $this->authorize('setujui', $revisiNilai);

        $service->setujuiRevisi($revisiNilai, $request->user());

        return back()->with('sukses', 'Revisi nilai disetujui dan nilai baru tersimpan di log audit.');
    }

    public function tolak(Request $request, RevisiNilai $revisiNilai, NilaiService $service): RedirectResponse
    {
        $this->authorize('tolak', $revisiNilai);

        $data = $request->validate([
            'catatan' => ['required', 'string', 'min:3', 'max:1000'],
        ], [], ['catatan' => 'catatan penolakan']);

        $service->tolakRevisi($revisiNilai, $request->user(), $data['catatan']);

        return back()->with('sukses', 'Permintaan revisi nilai ditolak dengan catatan yang dicatat.');
    }
}
