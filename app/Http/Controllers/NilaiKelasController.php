<?php

namespace App\Http\Controllers;

use App\Http\Requests\KomponenNilaiRequest;
use App\Http\Requests\NilaiRequest;
use App\Models\Kelas;
use App\Models\Nilai;
use App\Services\PenilaianService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NilaiKelasController extends Controller
{
    public function edit(Request $request, Kelas $kelas, PenilaianService $penilaian): View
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

        return view('siakad.nilai.form', [
            'kelas' => $kelas,
            'komponen' => $komponen,
            'mahasiswa' => $mahasiswa,
            'nilai' => $nilai,
            'hasil' => $penilaian->hasilKelas($kelas),
        ]);
    }

    public function update(NilaiRequest $request, Kelas $kelas): RedirectResponse
    {
        $this->authorize('kelolaNilai', $kelas);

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

        return redirect()
            ->route('nilai.edit', $kelas)
            ->with('sukses', 'Nilai berhasil disimpan dan dihitung otomatis.');
    }

    public function updateKomponen(KomponenNilaiRequest $request, Kelas $kelas): RedirectResponse
    {
        $this->authorize('kelolaNilai', $kelas);

        foreach ($request->validated('bobot') as $komponenId => $bobot) {
            $kelas->komponenNilai()
                ->whereKey($komponenId)
                ->update(['bobot' => $bobot]);
        }

        return redirect()
            ->route('nilai.edit', $kelas)
            ->with('sukses', 'Bobot komponen nilai berhasil diperbarui.');
    }
}
