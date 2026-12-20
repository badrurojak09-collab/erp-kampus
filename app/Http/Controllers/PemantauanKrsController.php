<?php

namespace App\Http\Controllers;

use App\Models\Krs;
use App\Models\OverrideProsesAkademik;
use App\Models\TahunAkademik;
use App\Services\KalenderProsesService;
use App\Services\PenilaianService;
use Illuminate\Http\RedirectResponse;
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

    public function show(Krs $krs, PenilaianService $penilaian, KalenderProsesService $kalender): View
    {
        $this->authorize('view', $krs);

        $krs->load(['mahasiswa.prodi', 'mahasiswa.dosenWali', 'tahunAkademik', 'items.kelas.mataKuliah', 'items.kelas.dosen', 'penyetuju']);

        $tahunAkademik = $krs->tahunAkademik;

        return view('siakad.krs.show', [
            'krs' => $krs,
            'hasil' => $penilaian->hasilKelasMahasiswa($krs),
            'dalamMasaKrs' => $tahunAkademik !== null && $kalender->dalamMasaKrs($tahunAkademik),
            'masaKrsTeks' => $tahunAkademik !== null ? $kalender->teksMasaKrs($tahunAkademik) : '-',
            'adaOverride' => $tahunAkademik !== null && $kalender->adaOverrideKrs($krs->mahasiswa, $tahunAkademik),
            'daftarOverride' => OverrideProsesAkademik::query()
                ->with('pengguna')
                ->where('jenis', 'krs')
                ->where('mahasiswa_id', $krs->mahasiswa_id)
                ->where('tahun_akademik_id', $krs->tahun_akademik_id)
                ->orderByDesc('id')
                ->get(),
        ]);
    }

    public function overrideKrs(Request $request, Krs $krs, KalenderProsesService $kalender): RedirectResponse
    {
        abort_unless($request->user()->isAdminAkademik(), 403);

        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], ['alasan' => 'alasan override']);

        $kalender->catatOverride(
            $request->user(),
            'krs',
            $data['alasan'],
            $krs->mahasiswa,
            null,
            $krs->tahunAkademik,
        );

        return back()->with('sukses', 'Override masa KRS dicatat di log. Mahasiswa dapat mengubah KRS pada tahun akademik ini.');
    }
}
