<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\PengumpulanTugas;
use App\Models\Skripsi;
use App\Models\Tugas;
use App\Services\KemiripanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class KemiripanController extends Controller
{
    public function cekPengumpulan(Request $request, Kelas $kelas, Tugas $tugas, PengumpulanTugas $pengumpulan, KemiripanService $service): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($tugas->kelas_id === $kelas->id, 404);
        abort_unless($pengumpulan->tugas_id === $tugas->id, 404);

        $boleh = $pengguna !== null && (
            $pengguna->hasRole('super_admin')
            || $pengguna->isAdminAkademik()
            || ($pengguna->isDosen() && $pengguna->dosen_id === $kelas->dosen_id)
        );

        abort_unless($boleh, 403);

        $service->cekPengumpulan($pengumpulan, $pengguna);

        return redirect()->route('lms.tugas.show', [$kelas, $tugas])->with('sukses', 'Pengecekan kemiripan selesai.');
    }

    public function cekSkripsi(Request $request, Skripsi $skripsi, KemiripanService $service): RedirectResponse
    {
        $pengguna = $request->user();

        $boleh = $pengguna !== null && (
            $pengguna->hasRole('super_admin')
            || $pengguna->isAdminAkademik()
            || ($pengguna->isDosen() && $pengguna->dosen_id !== null && $skripsi->melibatkanDosen((int) $pengguna->dosen_id))
        );

        abort_unless($boleh, 403);

        $service->cekSkripsi($skripsi, $pengguna);

        return redirect()->route('skripsi.show', $skripsi)->with('sukses', 'Pengecekan kemiripan selesai.');
    }
}
