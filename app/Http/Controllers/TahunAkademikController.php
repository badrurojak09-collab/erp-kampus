<?php

namespace App\Http\Controllers;

use App\Http\Requests\TahunAkademikRequest;
use App\Models\TahunAkademik;
use App\Services\KalenderAkademikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TahunAkademikController extends Controller
{
    public function index(Request $request): View
    {
        $daftarTahunAkademik = TahunAkademik::query()
            ->when($request->filled('q'), fn ($query) => $query->where('tahun', 'like', '%'.$request->query('q').'%'))
            ->orderByDesc('tahun')
            ->orderBy('semester')
            ->paginate(10)
            ->withQueryString();

        return view('master.tahun-akademik.index', [
            'daftarTahunAkademik' => $daftarTahunAkademik,
            'kataKunci' => $request->query('q'),
        ]);
    }

    public function create(KalenderAkademikService $kalender): View
    {
        return view('master.tahun-akademik.form', [
            'tahunAkademik' => new TahunAkademik,
            'prosesAkademik' => [],
        ]);
    }

    public function store(TahunAkademikRequest $request): RedirectResponse
    {
        $tahunAkademik = TahunAkademik::create($this->dataTersimpan($request));

        $this->sinkronkanStatusAktif($tahunAkademik);

        return redirect()
            ->route('tahun-akademik.index')
            ->with('sukses', 'Data tahun akademik berhasil ditambahkan.');
    }

    public function show(TahunAkademik $tahunAkademik): RedirectResponse
    {
        return redirect()->route('tahun-akademik.edit', $tahunAkademik);
    }

    public function edit(TahunAkademik $tahunAkademik, KalenderAkademikService $kalender): View
    {
        return view('master.tahun-akademik.form', [
            'tahunAkademik' => $tahunAkademik,
            'prosesAkademik' => $kalender->prosesAkademik($tahunAkademik),
        ]);
    }

    public function update(TahunAkademikRequest $request, TahunAkademik $tahunAkademik): RedirectResponse
    {
        $tahunAkademik->update($this->dataTersimpan($request));

        $this->sinkronkanStatusAktif($tahunAkademik);

        return redirect()
            ->route('tahun-akademik.index')
            ->with('sukses', 'Data tahun akademik berhasil diperbarui.');
    }

    public function destroy(TahunAkademik $tahunAkademik): RedirectResponse
    {
        $tahunAkademik->delete();

        return redirect()
            ->route('tahun-akademik.index')
            ->with('sukses', 'Data tahun akademik berhasil dihapus.');
    }

    /**
     * @return array{tahun: string, semester: string, is_aktif: bool}
     */
    private function dataTersimpan(TahunAkademikRequest $request): array
    {
        $data = $request->validated();

        return [
            'tahun' => $data['tahun'],
            'semester' => $data['semester'],
            'tanggal_mulai' => ($data['tanggal_mulai'] ?? null) ?: null,
            'tanggal_selesai' => ($data['tanggal_selesai'] ?? null) ?: null,
            'jumlah_pertemuan' => ($data['jumlah_pertemuan'] ?? null) !== null && $data['jumlah_pertemuan'] !== '' ? (int) $data['jumlah_pertemuan'] : null,
            'krs_mulai_at' => ($data['krs_mulai_at'] ?? null) ?: null,
            'krs_selesai_at' => ($data['krs_selesai_at'] ?? null) ?: null,
            'nilai_mulai_at' => ($data['nilai_mulai_at'] ?? null) ?: null,
            'nilai_selesai_at' => ($data['nilai_selesai_at'] ?? null) ?: null,
            'nilai_sah_at' => ($data['nilai_sah_at'] ?? null) ?: null,
            'is_aktif' => $request->boolean('is_aktif'),
        ];
    }

    /**
     * Hanya satu tahun akademik yang boleh aktif.
     */
    private function sinkronkanStatusAktif(TahunAkademik $tahunAkademik): void
    {
        if (! $tahunAkademik->is_aktif) {
            return;
        }

        TahunAkademik::query()
            ->whereKeyNot($tahunAkademik->getKey())
            ->update(['is_aktif' => false]);
    }
}
