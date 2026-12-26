<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\KomponenNilai;
use App\Models\Krs;
use App\Models\LmsNilaiPemetaan;
use App\Models\Nilai;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\ExcelService;
use App\Services\LmsNilaiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LmsNilaiController extends Controller
{
    public function index(Request $request, Kelas $kelas): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehLihat($pengguna, $kelas), 403);

        $bolehUbah = $this->bolehUbah($pengguna, $kelas);
        $draft = $kelas->status_nilai === 'draft';

        $komponen = $kelas->komponenNilai()->get();
        $pemetaan = LmsNilaiPemetaan::query()
            ->where('kelas_id', $kelas->id)
            ->get()
            ->keyBy('komponen_nilai_id');

        $rekapAktivitas = [];
        $nilaiLms = null;

        if ($bolehUbah) {
            $rekapAktivitas = app(LmsNilaiService::class)->rekapAktivitas($kelas);
        }

        if ($pengguna->isMahasiswa()) {
            $nilaiLms = app(LmsNilaiService::class)->nilaiLmsMahasiswa($kelas, $pengguna->mahasiswa);
        }

        return view('lms.nilai.index', [
            'kelas' => $kelas,
            'komponen' => $komponen,
            'pemetaan' => $pemetaan,
            'bolehUbah' => $bolehUbah,
            'draft' => $draft,
            'rekapAktivitas' => $rekapAktivitas,
            'nilaiLms' => $nilaiLms,
        ]);
    }

    public function storePemetaan(Request $request, Kelas $kelas, KomponenNilai $komponen): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($komponen->kelas_id === $kelas->id, 404);

        if ($kelas->status_nilai !== 'draft') {
            return redirect()->route('lms.nilai.index', $kelas)->with('gagal', 'Pemetaan hanya bisa diubah saat nilai masih draft.');
        }

        $data = $request->validate([
            'sumber' => ['required', 'in:tugas,kuis,kehadiran,kombinasi'],
            'tugas_ids_text' => ['nullable', 'string'],
            'kuis_ids_text' => ['nullable', 'string'],
            'bobot_tugas' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bobot_kuis' => ['nullable', 'integer', 'min:0', 'max:100'],
        ], [], [
            'sumber' => 'sumber nilai',
        ]);

        $tugasIds = collect(preg_split('/[\s,]+/', (string) ($data['tugas_ids_text'] ?? '')))
            ->filter(fn ($v) => is_numeric($v))
            ->map(fn ($v) => (int) $v)
            ->values()
            ->all();
        $kuisIds = collect(preg_split('/[\s,]+/', (string) ($data['kuis_ids_text'] ?? '')))
            ->filter(fn ($v) => is_numeric($v))
            ->map(fn ($v) => (int) $v)
            ->values()
            ->all();

        if ($data['sumber'] === 'kombinasi') {
            $bt = (int) ($data['bobot_tugas'] ?? 50);
            $bk = (int) ($data['bobot_kuis'] ?? 50);
            if ($bt + $bk !== 100) {
                return redirect()->route('lms.nilai.index', $kelas)->with('gagal', 'Bobot tugas dan kuis harus berjumlah 100.');
            }
        }

        LmsNilaiPemetaan::updateOrCreate(
            ['komponen_nilai_id' => $komponen->id],
            [
                'kelas_id' => $kelas->id,
                'komponen_nilai_id' => $komponen->id,
                'sumber' => $data['sumber'],
                'tugas_ids' => $tugasIds ?: null,
                'kuis_ids' => $kuisIds ?: null,
                'bobot_tugas' => $data['bobot_tugas'] ?? null,
                'bobot_kuis' => $data['bobot_kuis'] ?? null,
                'created_by' => $pengguna->id,
            ]
        );

        return redirect()->route('lms.nilai.index', $kelas)->with('sukses', 'Pemetaan disimpan.');
    }

    public function destroyPemetaan(Request $request, Kelas $kelas, KomponenNilai $komponen): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($komponen->kelas_id === $kelas->id, 404);

        if ($kelas->status_nilai !== 'draft') {
            return redirect()->route('lms.nilai.index', $kelas)->with('gagal', 'Pemetaan hanya bisa dihapus saat nilai masih draft.');
        }

        LmsNilaiPemetaan::query()->where('komponen_nilai_id', $komponen->id)->delete();

        return redirect()->route('lms.nilai.index', $kelas)->with('sukses', 'Pemetaan dihapus.');
    }

    public function pratinjau(Request $request, Kelas $kelas, KomponenNilai $komponen): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($komponen->kelas_id === $kelas->id, 404);

        $pemetaan = LmsNilaiPemetaan::query()->where('komponen_nilai_id', $komponen->id)->first();
        abort_if($pemetaan === null, 404);

        $baris = app(LmsNilaiService::class)->pratinjau($kelas, $komponen, $pemetaan);

        return view('lms.nilai.pratinjau', [
            'kelas' => $kelas,
            'komponen' => $komponen,
            'pemetaan' => $pemetaan,
            'baris' => $baris,
            'draft' => $kelas->status_nilai === 'draft',
        ]);
    }

    public function simpan(Request $request, Kelas $kelas, KomponenNilai $komponen): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);
        abort_unless($komponen->kelas_id === $kelas->id, 404);

        if ($kelas->status_nilai !== 'draft') {
            return redirect()->route('lms.nilai.index', $kelas)->with('gagal', 'Nilai hanya bisa ditulis saat status draft.');
        }

        $pemetaan = LmsNilaiPemetaan::query()->where('komponen_nilai_id', $komponen->id)->first();
        abort_if($pemetaan === null, 404);

        $baris = app(LmsNilaiService::class)->pratinjau($kelas, $komponen, $pemetaan);

        foreach ($baris as $row) {
            $mhs = $row['mahasiswa'];
            $lama = $row['lama'];
            $nilai = Nilai::query()->updateOrCreate(
                ['komponen_nilai_id' => $komponen->id, 'mahasiswa_id' => $mhs->id],
                ['nilai' => $row['baru']]
            );

            app(AuditLogService::class)->catat(
                'simpan_nilai_lms',
                Nilai::class,
                $nilai->id,
                $lama === null ? null : ['nilai' => $lama],
                ['nilai' => $row['baru'], 'komponen_nilai_id' => $komponen->id, 'mahasiswa_id' => $mhs->id]
            );
        }

        return redirect()->route('lms.nilai.index', $kelas)->with('sukses', 'Nilai disimpan dari LMS.');
    }

    public function rekapCsv(Request $request, Kelas $kelas): StreamedResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);

        $baris = app(LmsNilaiService::class)->rekapAktivitas($kelas);

        return response()->streamDownload(function () use ($baris) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['NIM', 'Nama', 'Materi Dibaca', 'Total Materi', 'Tugas Dikumpulkan', 'Total Tugas', 'Rata Tugas', 'Kuis Dikerjakan', 'Total Kuis', 'Kuis Terbaik', 'Balasan Forum', 'Kehadiran (%)'], ';');

            foreach ($baris as $row) {
                fputcsv($handle, [
                    $row['mahasiswa']->nim,
                    $row['mahasiswa']->nama,
                    $row['materi_dibaca'],
                    $row['total_materi'],
                    $row['tugas_dikumpulkan'],
                    $row['total_tugas'],
                    $row['rata_tugas'],
                    $row['kuis_dikerjakan'],
                    $row['total_kuis'],
                    $row['kuis_terbaik'],
                    $row['balasan_forum'],
                    $row['kehadiran'],
                ], ';');
            }

            fclose($handle);
        }, 'rekap-aktivitas-lms-'.$kelas->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function rekapXlsx(Request $request, Kelas $kelas, ExcelService $excel): BinaryFileResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);

        $baris = app(LmsNilaiService::class)->rekapAktivitas($kelas);

        $data = array_map(fn ($row) => [
            $row['mahasiswa']->nim,
            $row['mahasiswa']->nama,
            $row['materi_dibaca'],
            $row['total_materi'],
            $row['tugas_dikumpulkan'],
            $row['total_tugas'],
            $row['rata_tugas'],
            $row['kuis_dikerjakan'],
            $row['total_kuis'],
            $row['kuis_terbaik'],
            $row['balasan_forum'],
            $row['kehadiran'],
        ], $baris);

        return $excel->ekspor(
            'rekap-aktivitas-lms-'.$kelas->id.'.xlsx',
            'Rekap Aktivitas LMS',
            ['NIM', 'Nama', 'Materi Dibaca', 'Total Materi', 'Tugas Dikumpulkan', 'Total Tugas', 'Rata Tugas', 'Kuis Dikerjakan', 'Total Kuis', 'Kuis Terbaik', 'Balasan Forum', 'Kehadiran (%)'],
            $data,
            [12, 24, 14, 12, 18, 12, 12, 16, 12, 14, 14, 14],
        );
    }

    private function bolehLihat(?User $pengguna, Kelas $kelas): bool
    {
        if ($pengguna === null) {
            return false;
        }

        if ($pengguna->hasRole('super_admin') || $pengguna->isAdminAkademik()) {
            return true;
        }

        if ($pengguna->isOperatorProdi()) {
            return $pengguna->bolehAksesProdi($kelas->mataKuliah?->prodi_id);
        }

        if ($pengguna->isDosen()) {
            return $pengguna->dosen_id === $kelas->dosen_id;
        }

        if ($pengguna->isMahasiswa()) {
            $mahasiswaId = $pengguna->mahasiswa?->id;
            if ($mahasiswaId === null) {
                return false;
            }

            return Krs::query()
                ->where('mahasiswa_id', $mahasiswaId)
                ->where('status', 'disetujui')
                ->whereHas('items', fn ($query) => $query->where('kelas_id', $kelas->id))
                ->exists();
        }

        return false;
    }

    private function bolehUbah(?User $pengguna, Kelas $kelas): bool
    {
        if ($pengguna === null) {
            return false;
        }

        if ($pengguna->hasRole('super_admin')) {
            return true;
        }

        return $pengguna->isDosen() && $pengguna->dosen_id === $kelas->dosen_id;
    }
}
