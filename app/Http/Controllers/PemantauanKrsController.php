<?php

namespace App\Http\Controllers;

use App\Models\Krs;
use App\Models\TahunAkademik;
use App\Services\PenilaianService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PemantauanKrsController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Krs::class);

        $pengguna = $request->user();
        $tahunAkademikId = $request->integer('tahun_akademik') ?: TahunAkademik::aktif()->value('id');

        $daftarKrs = Krs::query()
            ->when($pengguna->isOperatorProdi(), fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('prodi_id', $pengguna->prodi_id),
            ))
            ->when($tahunAkademikId, fn ($query) => $query->where('tahun_akademik_id', $tahunAkademikId))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->query('status')))
            ->when($request->filled('q'), fn ($query) => $query->whereHas(
                'mahasiswa',
                fn ($sub) => $sub->where('nama', 'like', '%'.$request->query('q').'%')
                    ->orWhere('nim', 'like', '%'.$request->query('q').'%'),
            ))
            ->with(['mahasiswa.prodi', 'tahunAkademik'])
            ->withCount('items')
            ->withSum('items', 'sks')
            ->orderByDesc('updated_at')
            ->paginate(12)
            ->withQueryString();

        return view('siakad.krs.pemantauan', [
            'daftarKrs' => $daftarKrs,
            'daftarTahunAkademik' => TahunAkademik::orderByDesc('tahun')->get(),
            'tahunAkademikId' => $tahunAkademikId,
            'kataKunci' => $request->query('q'),
            'statusTerpilih' => $request->query('status'),
            'pilihanStatus' => Krs::STATUS,
        ]);
    }

    public function show(Krs $krs, PenilaianService $penilaian): View
    {
        $this->authorize('view', $krs);

        $krs->load(['mahasiswa.prodi', 'mahasiswa.dosenWali', 'tahunAkademik', 'items.kelas.mataKuliah', 'items.kelas.dosen', 'penyetuju']);

        return view('siakad.krs.show', [
            'krs' => $krs,
            'hasil' => $penilaian->hasilKelasMahasiswa($krs),
        ]);
    }
}
