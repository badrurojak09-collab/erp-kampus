<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\KrsItem;
use App\Services\BlokAkademikService;
use App\Services\KalenderProsesService;
use App\Services\KeuanganService;
use App\Services\KrsService;
use App\Services\PenilaianService;
use App\Services\RekapPresensiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KrsController extends Controller
{
    public function index(
        Request $request,
        KrsService $krsService,
        PenilaianService $penilaian,
        KeuanganService $keuangan,
        KalenderProsesService $kalender,
        RekapPresensiService $rekapPresensi,
        BlokAkademikService $blokService,
    ): View {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        $tahunAkademik = $krsService->tahunAkademikAktif();
        $krs = $krsService->krsAktif($mahasiswa);
        $krs->load(['items.kelas.mataKuliah', 'items.kelas.dosen', 'items.kelas.komponenNilai']);

        $blok = $blokService->blokUntuk($mahasiswa, $tahunAkademik);
        $dalamMasaKrs = $blok !== null
            ? $blokService->dalamMasaKrs($blok)
            : $kalender->dalamMasaKrs($tahunAkademik);
        $adaOverride = $kalender->adaOverrideKrs($mahasiswa, $tahunAkademik);
        $statusMahasiswa = $mahasiswa->status;
        $bolehUbahKrs = $krs->bisaDiubah() && $statusMahasiswa === 'aktif' && ($dalamMasaKrs || $adaOverride);

        $kelasTerpilih = $krs->items->pluck('kelas_id')->all();

        $kelasTersedia = Kelas::query()
            ->where('tahun_akademik_id', $tahunAkademik->id)
            ->whereHas('mataKuliah', fn ($query) => $query->where('prodi_id', $mahasiswa->prodi_id))
            ->whereNotIn('id', $kelasTerpilih)
            ->with(['mataKuliah.prasyarat', 'dosen'])
            ->withCount(['krsItem as pendaftar_count' => fn ($query) => $query
                ->whereHas('krs', fn ($sub) => $sub->whereIn('status', ['diajukan', 'disetujui']))])
            ->orderBy('mata_kuliah_id')
            ->get();

        return view('siakad.krs.index', [
            'mahasiswa' => $mahasiswa,
            'tahunAkademik' => $tahunAkademik,
            'krs' => $krs,
            'kelasTersedia' => $kelasTersedia,
            'batasSks' => $krsService->batasSks($mahasiswa),
            'ipk' => $penilaian->ipk($mahasiswa),
            'tunggakan' => $keuangan->totalTunggakan($mahasiswa),
            'diblokir' => $keuangan->blokirKrs($mahasiswa),
            'dalamMasaKrs' => $dalamMasaKrs,
            'adaOverride' => $adaOverride,
            'masaKrsTeks' => $blok !== null
                ? $blokService->teksMasaKrs($blok)
                : $kalender->teksMasaKrs($tahunAkademik),
            'blok' => $blok,
            'modeBlok' => $blokService->mode(),
            'bolehUbahKrs' => $bolehUbahKrs,
            'kehadiran' => $rekapPresensi->ringkasUntukItems($krs->items, $mahasiswa),
            'ambangKehadiran' => $rekapPresensi->ambang(),
        ]);
    }

    public function tambahKelas(Request $request, KrsService $krsService): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'integer', 'exists:kelas,id'],
        ]);

        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        $krs = $krsService->krsAktif($mahasiswa);
        $this->authorize('update', $krs);

        $kelas = Kelas::with('mataKuliah')->findOrFail($data['kelas_id']);
        $krsService->tambahKelas($krs, $kelas);

        return redirect()
            ->route('krs.index')
            ->with('sukses', 'Kelas '.$kelas->mataKuliah->nama.' berhasil ditambahkan ke KRS.');
    }

    public function hapusKelas(KrsItem $krsItem, KrsService $krsService): RedirectResponse
    {
        $krs = $krsItem->krs;
        $this->authorize('update', $krs);

        $krsService->hapusKelas($krs, $krsItem);

        return redirect()
            ->route('krs.index')
            ->with('sukses', 'Kelas berhasil dihapus dari KRS.');
    }

    public function ajukan(Request $request, KrsService $krsService): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_if($mahasiswa === null, 403, 'Akun Anda belum terhubung ke data mahasiswa.');

        $krs = $krsService->krsAktif($mahasiswa);
        $this->authorize('ajukan', $krs);

        $krsService->ajukan($krs);

        return redirect()
            ->route('krs.index')
            ->with('sukses', 'KRS berhasil diajukan. Menunggu persetujuan dosen wali.');
    }
}
