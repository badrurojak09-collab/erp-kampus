<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\KomponenNilaiCpmk;
use App\Models\ObeCpmk;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Services\ObeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ObeCapaianController extends Controller
{
    public function __construct(protected ObeService $service) {}

    public function mapping(Kelas $kelas): View
    {
        $cpmkList = ObeCpmk::where('mata_kuliah_id', $kelas->mata_kuliah_id)->orderBy('urutan')->get();
        $komponen = $kelas->komponenNilai;
        $terpilih = KomponenNilaiCpmk::whereIn('komponen_nilai_id', $komponen->pluck('id'))->get()->groupBy('komponen_nilai_id');

        return view('obe.capaian.mapping', ['kelas' => $kelas, 'cpmkList' => $cpmkList, 'komponen' => $komponen, 'terpilih' => $terpilih]);
    }

    public function simpanMapping(Request $request, Kelas $kelas): RedirectResponse
    {
        foreach ($kelas->komponenNilai as $komponen) {
            KomponenNilaiCpmk::where('komponen_nilai_id', $komponen->id)->delete();
            $pilihan = $request->input('cpmk.'.$komponen->id, []);
            foreach ($pilihan as $cpmkId => $data) {
                if (! empty($data['aktif'])) {
                    KomponenNilaiCpmk::create([
                        'komponen_nilai_id' => $komponen->id,
                        'cpmk_id' => $cpmkId,
                        'bobot' => $data['bobot'] ?? 100,
                    ]);
                }
            }
        }

        return back()->with('sukses', 'Pemetaan komponen nilai ke CPMK berhasil disimpan.');
    }

    public function kelas(Kelas $kelas): View
    {
        $data = $this->service->dataKelas($kelas);

        return view('obe.capaian.kelas', ['kelas' => $kelas] + $data);
    }

    public function prodi(Request $request): View
    {
        $prodiId = $request->input('prodi_id', $request->user()->prodi_id);
        $prodi = Prodi::findOrFail($prodiId);
        $tahun = $request->filled('tahun_akademik_id') ? TahunAkademik::find($request->tahun_akademik_id) : TahunAkademik::aktif()->first();
        $data = $this->service->dataProdi($prodi, $tahun);

        return view('obe.capaian.prodi', ['prodi' => $prodi, 'tahun' => $tahun, 'daftarProdi' => Prodi::aktif()->orderBy('nama')->get(), 'daftarTahun' => TahunAkademik::orderByDesc('tahun')->get()] + $data);
    }

    public function mahasiswa(Request $request): View
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403);
        $capaian = $this->service->capaianCplMahasiswa($mahasiswa);

        return view('obe.capaian.mahasiswa', ['mahasiswa' => $mahasiswa, 'capaian' => $capaian]);
    }
}
