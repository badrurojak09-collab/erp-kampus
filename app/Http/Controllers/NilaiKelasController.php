<?php

namespace App\Http\Controllers;

use App\Http\Requests\KomponenNilaiRequest;
use App\Http\Requests\NilaiRequest;
use App\Http\Requests\RevisiNilaiRequest;
use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\RevisiNilai;
use App\Services\KalenderProsesService;
use App\Services\NilaiService;
use App\Services\PenilaianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NilaiKelasController extends Controller
{
    public function edit(Request $request, Kelas $kelas, PenilaianService $penilaian, NilaiService $nilaiService, KalenderProsesService $kalender): View
    {
        $this->authorize('kelolaNilai', $kelas);

        $kelas->load(['mataKuliah', 'dosen', 'tahunAkademik', 'komponenNilai']);

        $komponen = $kelas->komponenNilai()->orderBy('id')->get();
        $mahasiswa = $kelas->mahasiswaTerdaftar();

        $nilai = Nilai::query()
            ->whereIn('komponen_nilai_id', $komponen->pluck('id'))
            ->whereIn('mahasiswa_id', $mahasiswa->pluck('id'))
            ->get()
            ->keyBy(fn (Nilai $baris) => $baris->komponen_nilai_id.'-'.$baris->mahasiswa_id);

        $tahunAkademik = $kelas->tahunAkademik;
        $dalamMasaNilai = $tahunAkademik === null ? true : $kalender->dalamMasaNilai($tahunAkademik);
        $terkunci = $nilaiService->terkunci($kelas);
        $pengguna = $request->user();

        $daftarRevisi = RevisiNilai::query()
            ->with(['peminta', 'penyetuju'])
            ->whereIn('nilai_id', $nilai->pluck('id'))
            ->orderByDesc('id')
            ->get()
            ->groupBy('nilai_id');

        return view('siakad.nilai.form', [
            'kelas' => $kelas,
            'komponen' => $komponen,
            'mahasiswa' => $mahasiswa,
            'nilai' => $nilai,
            'hasil' => $penilaian->hasilKelas($kelas),
            'terkunci' => $terkunci,
            'dalamMasaNilai' => $dalamMasaNilai,
            'masaNilaiTeks' => $tahunAkademik !== null ? $kalender->teksMasaNilai($tahunAkademik) : '-',
            'bolehUbah' => ! $terkunci && ($dalamMasaNilai || $pengguna->isAdminAkademik()),
            'bisaSahkan' => $kelas->status_nilai === 'diajukan' && $pengguna->can('sahkanNilai', $kelas),
            'daftarRevisi' => $daftarRevisi,
        ]);
    }

    public function update(NilaiRequest $request, Kelas $kelas, NilaiService $nilaiService): RedirectResponse
    {
        $this->authorize('kelolaNilai', $kelas);

        $nilaiService->pastikanBolehUbah($kelas, $request->user(), $request->input('alasan_override'));

        $komponenIds = $kelas->komponenNilai()->pluck('id')->all();
        $mahasiswaIds = $kelas->mahasiswaTerdaftar()->pluck('id')->all();

        DB::transaction(function () use ($request, $komponenIds, $mahasiswaIds): void {
            foreach ($request->validated('nilai', []) as $komponenId => $daftarNilai) {
                if (! in_array((int) $komponenId, $komponenIds, true)) {
                    continue;
                }

                foreach ($daftarNilai as $mahasiswaId => $nilai) {
                    if (! in_array((int) $mahasiswaId, $mahasiswaIds, true)) {
                        continue;
                    }

                    if ($nilai === null || $nilai === '') {
                        Nilai::query()
                            ->where('komponen_nilai_id', $komponenId)
                            ->where('mahasiswa_id', $mahasiswaId)
                            ->delete();

                        continue;
                    }

                    Nilai::updateOrCreate(
                        ['komponen_nilai_id' => $komponenId, 'mahasiswa_id' => $mahasiswaId],
                        ['nilai' => $nilai],
                    );
                }
            }
        });

        if ($kelas->status_nilai === 'diajukan') {
            $kelas->update(['status_nilai' => 'draft', 'nilai_diajukan_at' => null]);
        }

        return redirect()
            ->route('nilai.edit', $kelas)
            ->with('sukses', 'Nilai berhasil disimpan dan dihitung otomatis.');
    }

    public function updateKomponen(KomponenNilaiRequest $request, Kelas $kelas, NilaiService $nilaiService): RedirectResponse
    {
        $this->authorize('kelolaNilai', $kelas);

        $nilaiService->pastikanBolehUbah($kelas, $request->user(), $request->input('alasan_override'));

        foreach ($request->validated('bobot') as $komponenId => $bobot) {
            $kelas->komponenNilai()
                ->whereKey($komponenId)
                ->update(['bobot' => $bobot]);
        }

        return redirect()
            ->route('nilai.edit', $kelas)
            ->with('sukses', 'Bobot komponen nilai berhasil diperbarui.');
    }

    public function ajukan(Request $request, Kelas $kelas, NilaiService $nilaiService): RedirectResponse
    {
        $this->authorize('kelolaNilai', $kelas);

        $nilaiService->ajukan($kelas, $request->user());

        return redirect()
            ->route('nilai.edit', $kelas)
            ->with('sukses', 'Nilai diajukan ke admin akademik dan menunggu pengesahan.');
    }

    public function sahkan(Request $request, Kelas $kelas, NilaiService $nilaiService): RedirectResponse
    {
        $this->authorize('sahkanNilai', $kelas);

        $nilaiService->sahkan($kelas, $request->user());

        return redirect()
            ->route('nilai.edit', $kelas)
            ->with('sukses', 'Nilai kelas disahkan dan dikunci. Perubahan berikutnya lewat permintaan revisi nilai.');
    }

    public function ajukanRevisi(RevisiNilaiRequest $request, Kelas $kelas, NilaiService $nilaiService): RedirectResponse
    {
        $this->authorize('kelolaNilai', $kelas);

        $data = $request->validated();

        $nilai = Nilai::query()
            ->whereKey($data['nilai_id'])
            ->whereHas('komponenNilai', fn ($query) => $query->where('kelas_id', $kelas->id))
            ->firstOrFail();

        $nilaiService->ajukanRevisi(
            $nilai,
            $request->user(),
            (float) $data['nilai_baru'],
            $data['alasan'],
        );

        return redirect()
            ->route('nilai.edit', $kelas)
            ->with('sukses', 'Permintaan revisi nilai dikirim dan menunggu persetujuan admin akademik.');
    }
}
