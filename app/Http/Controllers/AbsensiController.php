<?php

namespace App\Http\Controllers;

use App\Http\Requests\AbsensiRequest;
use App\Models\Absensi;
use App\Models\Kelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    public function edit(Request $request, Kelas $kelas, int $pertemuan): View
    {
        $this->authorize('kelolaAbsensi', $kelas);

        abort_unless($pertemuan >= 1 && $pertemuan <= config('siakad.pertemuan_maksimal'), 404);

        $kelas->load(['mataKuliah', 'dosen', 'tahunAkademik']);

        return view('siakad.absensi.form', [
            'kelas' => $kelas,
            'pertemuan' => $pertemuan,
            'mahasiswa' => $kelas->mahasiswaTerdaftar(),
            'absensi' => $kelas->absensi()
                ->where('pertemuan', $pertemuan)
                ->get()
                ->keyBy('mahasiswa_id'),
            'pilihanStatus' => Absensi::STATUS,
        ]);
    }

    public function update(AbsensiRequest $request, Kelas $kelas, int $pertemuan): RedirectResponse
    {
        $this->authorize('kelolaAbsensi', $kelas);

        abort_unless($pertemuan >= 1 && $pertemuan <= config('siakad.pertemuan_maksimal'), 404);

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

        return redirect()
            ->route('absensi.edit', ['kelas' => $kelas, 'pertemuan' => $pertemuan])
            ->with('sukses', 'Absensi pertemuan '.$pertemuan.' berhasil disimpan.');
    }
}
