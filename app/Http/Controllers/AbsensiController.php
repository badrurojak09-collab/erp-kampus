<?php

namespace App\Http\Controllers;

use App\Http\Requests\AbsensiRequest;
use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\TahunAkademik;
use App\Services\KalenderAkademikService;
use App\Services\RekapPresensiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    public function edit(Request $request, Kelas $kelas, int $pertemuan, KalenderAkademikService $kalender): View
    {
        $this->authorize('kelolaAbsensi', $kelas);

        [$jadwal, $jumlahPertemuan] = $this->jadwalKelas($kelas, $kalender);

        abort_unless($pertemuan >= 1 && $pertemuan <= $jumlahPertemuan, 404);

        $kelas->load(['mataKuliah', 'dosen', 'tahunAkademik']);

        return view('siakad.absensi.form', [
            'kelas' => $kelas,
            'pertemuan' => $pertemuan,
            'jadwalPertemuan' => $jadwal,
            'tanggalPertemuan' => $jadwal[$pertemuan - 1] ?? null,
            'mahasiswa' => $kelas->mahasiswaTerdaftar(),
            'absensi' => $kelas->absensi()
                ->where('pertemuan', $pertemuan)
                ->get()
                ->keyBy('mahasiswa_id'),
            'pilihanStatus' => Absensi::STATUS,
        ]);
    }

    public function update(AbsensiRequest $request, Kelas $kelas, int $pertemuan, KalenderAkademikService $kalender, RekapPresensiService $rekapPresensi): RedirectResponse
    {
        $this->authorize('kelolaAbsensi', $kelas);

        [, $jumlahPertemuan] = $this->jadwalKelas($kelas, $kalender);

        abort_unless($pertemuan >= 1 && $pertemuan <= $jumlahPertemuan, 404);

        $mahasiswaIds = $kelas->mahasiswaTerdaftar()->pluck('id');
        $status = $request->validated('status');

        foreach ($status as $mahasiswaId => $nilai) {
            if (! $mahasiswaIds->contains((int) $mahasiswaId)) {
                continue;
            }

            $kelas->absensi()->updateOrCreate(
                ['mahasiswa_id' => $mahasiswaId, 'pertemuan' => $pertemuan],
                ['status' => $nilai, 'dicatat_oleh_id' => $request->user()->id],
            );
        }

        $rekapPresensi->perbaruiFlagKelas($kelas);

        return redirect()
            ->route('absensi.edit', ['kelas' => $kelas, 'pertemuan' => $pertemuan])
            ->with('sukses', 'Absensi pertemuan '.$pertemuan.' berhasil disimpan.');
    }

    /**
     * @return array{0: array<int, Carbon>, 1: int}
     */
    private function jadwalKelas(Kelas $kelas, KalenderAkademikService $kalender): array
    {
        $tahun = $kelas->tahunAkademik ?? TahunAkademik::aktif()->first();
        $jadwal = $tahun !== null ? $kalender->tanggalPertemuan($tahun, $kelas->hari) : [];
        $jumlah = count($jadwal) > 0
            ? count($jadwal)
            : ($tahun !== null ? $kalender->jumlahPertemuan($tahun) : (int) config('siakad.pertemuan_maksimal', 16));

        return [$jadwal, max(1, $jumlah)];
    }
}
