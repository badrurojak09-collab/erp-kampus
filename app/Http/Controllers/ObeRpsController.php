<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\ObeRps;
use App\Models\ObeRpsPertemuan;
use App\Models\ObeSubCpmk;
use App\Services\PdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ObeRpsController extends Controller
{
    public function index(Request $request): View
    {
        $daftar = ObeRps::with(['kelas.mataKuliah', 'mataKuliah', 'dosen'])
            ->when($request->user()->isDosen(), fn ($q) => $q->where('dosen_id', $request->user()->dosen_id))
            ->when($request->user()->isOperatorProdi(), fn ($q) => $q->whereHas('mataKuliah', fn ($m) => $m->where('prodi_id', $request->user()->prodi_id)))
            ->orderByDesc('id')->paginate(15)->withQueryString();

        return view('obe.rps.index', ['daftar' => $daftar]);
    }

    public function create(Request $request): View
    {
        return view('obe.rps.form', [
            'item' => new ObeRps,
            'daftarKelas' => Kelas::with('mataKuliah')->orderByDesc('id')->limit(100)->get(),
            'daftarMk' => MataKuliah::orderBy('kode')->get(),
            'daftarSub' => ObeSubCpmk::with('cpmk')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rps = ObeRps::create([
            'kelas_id' => $request->input('kelas_id') ?: null,
            'mata_kuliah_id' => $request->input('mata_kuliah_id') ?: null,
            'tahun_akademik_id' => $request->input('tahun_akademik_id') ?: null,
            'dosen_id' => $request->input('dosen_id') ?: $request->user()->dosen_id,
            'judul' => $request->input('judul'),
            'deskripsi' => $request->input('deskripsi'),
            'referensi' => $request->input('referensi'),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('obe.rps.edit', $rps)->with('sukses', 'RPS berhasil dibuat. Silakan lengkapi pertemuan.');
    }

    public function edit(ObeRps $rps): View
    {
        $rps->load('pertemuan.subCpmk', 'pertemuan.indikator');

        return view('obe.rps.form', [
            'item' => $rps,
            'daftarKelas' => Kelas::with('mataKuliah')->orderByDesc('id')->limit(100)->get(),
            'daftarMk' => MataKuliah::orderBy('kode')->get(),
            'daftarSub' => ObeSubCpmk::with('cpmk')->get(),
        ]);
    }

    public function update(Request $request, ObeRps $rps): RedirectResponse
    {
        $rps->update([
            'kelas_id' => $request->input('kelas_id') ?: null,
            'mata_kuliah_id' => $request->input('mata_kuliah_id') ?: null,
            'tahun_akademik_id' => $request->input('tahun_akademik_id') ?: null,
            'judul' => $request->input('judul'),
            'deskripsi' => $request->input('deskripsi'),
            'referensi' => $request->input('referensi'),
        ]);

        return back()->with('sukses', 'RPS berhasil diperbarui.');
    }

    public function destroy(ObeRps $rps): RedirectResponse
    {
        $rps->delete();

        return redirect()->route('obe.rps.index')->with('sukses', 'RPS berhasil dihapus.');
    }

    public function copy(ObeRps $rps): RedirectResponse
    {
        $baru = ObeRps::create([
            'kelas_id' => $rps->kelas_id,
            'mata_kuliah_id' => $rps->mata_kuliah_id,
            'tahun_akademik_id' => $rps->tahun_akademik_id,
            'dosen_id' => $rps->dosen_id,
            'judul' => $rps->judul.' (Salinan)',
            'deskripsi' => $rps->deskripsi,
            'referensi' => $rps->referensi,
            'created_by' => request()->user()->id,
        ]);
        foreach ($rps->pertemuan as $p) {
            ObeRpsPertemuan::create([
                'rps_id' => $baru->id,
                'minggu' => $p->minggu,
                'sub_cpmk_id' => $p->sub_cpmk_id,
                'indikator_id' => $p->indikator_id,
                'materi' => $p->materi,
                'metode' => $p->metode,
                'bentuk_penilaian' => $p->bentuk_penilaian,
                'bobot' => $p->bobot,
                'urutan' => $p->urutan,
            ]);
        }

        return redirect()->route('obe.rps.edit', $baru)->with('sukses', 'RPS berhasil disalin.');
    }

    public function storePertemuan(Request $request, ObeRps $rps): RedirectResponse
    {
        ObeRpsPertemuan::create([
            'rps_id' => $rps->id,
            'minggu' => (int) $request->input('minggu'),
            'sub_cpmk_id' => $request->input('sub_cpmk_id') ?: null,
            'indikator_id' => $request->input('indikator_id') ?: null,
            'materi' => $request->input('materi'),
            'metode' => $request->input('metode'),
            'bentuk_penilaian' => $request->input('bentuk_penilaian'),
            'bobot' => $request->input('bobot') ?: null,
            'urutan' => (int) $request->input('urutan', 0),
        ]);

        return back()->with('sukses', 'Pertemuan berhasil ditambahkan.');
    }

    public function destroyPertemuan(ObeRpsPertemuan $pertemuan): RedirectResponse
    {
        $rpsId = $pertemuan->rps_id;
        $pertemuan->delete();

        return redirect()->route('obe.rps.edit', $rpsId)->with('sukses', 'Pertemuan berhasil dihapus.');
    }

    public function pdf(ObeRps $rps, PdfService $pdf): Response
    {
        $rps->load('pertemuan.subCpmk.cpmk', 'pertemuan.indikator', 'mataKuliah', 'kelas', 'dosen', 'tahunAkademik');

        return $pdf->render('obe.rps.pdf', ['rps' => $rps], 'rps-'.$rps->id.'.pdf', false);
    }
}
