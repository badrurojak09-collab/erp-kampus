<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\PresensiPercobaan;
use App\Models\PresensiSesi;
use App\Models\User;
use App\Services\KalenderAkademikService;
use App\Services\RekapPresensiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LmsPresensiController extends Controller
{
    public function index(Request $request, Kelas $kelas): View
    {
        $pengguna = $request->user();
        abort_unless($this->bolehLihat($pengguna, $kelas), 403);

        $bolehUbah = $this->bolehUbah($pengguna, $kelas);
        $kalender = app(KalenderAkademikService::class);
        $jumlahPertemuan = $kalender->jumlahPertemuan($kelas->tahunAkademik);

        $sesiPerPertemuan = PresensiSesi::query()
            ->where('kelas_id', $kelas->id)
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('pertemuan');

        $pertemuanList = collect(range(1, $jumlahPertemuan))->map(function ($nomor) use ($sesiPerPertemuan, $kelas) {
            $sesi = $sesiPerPertemuan->get($nomor)?->first();
            $hadir = 0;
            if ($sesi) {
                $hadir = Absensi::query()
                    ->where('kelas_id', $kelas->id)
                    ->where('pertemuan', $nomor)
                    ->where('status', 'hadir')
                    ->count();
            }

            return [
                'nomor' => $nomor,
                'sesi' => $sesi,
                'hadir' => $hadir,
            ];
        });

        $rekapMahasiswa = null;
        if ($pengguna->isMahasiswa()) {
            $rekapMahasiswa = app(RekapPresensiService::class)->ringkas($kelas, $pengguna->mahasiswa);
        }

        $sesiBuka = PresensiSesi::query()
            ->where('kelas_id', $kelas->id)
            ->where('status', 'buka')
            ->get();

        return view('lms.presensi.index', [
            'kelas' => $kelas,
            'bolehUbah' => $bolehUbah,
            'pertemuanList' => $pertemuanList,
            'rekapMahasiswa' => $rekapMahasiswa,
            'sesiBuka' => $sesiBuka,
        ]);
    }

    public function buka(Request $request, Kelas $kelas): RedirectResponse
    {
        $pengguna = $request->user();
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);

        $kalender = app(KalenderAkademikService::class);
        $jumlah = $kalender->jumlahPertemuan($kelas->tahunAkademik);

        $data = $request->validate([
            'pertemuan' => ['required', 'integer', 'min:1', 'max:'.$jumlah],
            'durasi_menit' => ['nullable', 'integer', 'min:0', 'max:1440'],
        ], [], [
            'pertemuan' => 'pertemuan',
            'durasi_menit' => 'durasi',
        ]);

        // Tutup sesi sebelumnya untuk pertemuan yang sama.
        PresensiSesi::query()
            ->where('kelas_id', $kelas->id)
            ->where('pertemuan', (int) $data['pertemuan'])
            ->where('status', 'buka')
            ->update(['status' => 'tutup', 'ditutup_at' => now()]);

        $kode = strtoupper(Str::random(6));
        $durasi = array_key_exists('durasi_menit', $data) ? (int) $data['durasi_menit'] : 15;
        $batas = $durasi > 0 ? now()->addMinutes($durasi) : null;

        $sesi = PresensiSesi::create([
            'kelas_id' => $kelas->id,
            'pertemuan' => (int) $data['pertemuan'],
            'kode_hash' => PresensiSesi::buatKodeHash($kode),
            'batas_at' => $batas,
            'status' => 'buka',
            'dibuka_oleh_id' => $pengguna->id,
            'dibuka_at' => now(),
        ]);

        return redirect()->route('lms.presensi.sesi', $sesi)->with('kode_sesi', $kode);
    }

    public function sesi(Request $request, PresensiSesi $sesi): View
    {
        $pengguna = $request->user();
        $kelas = $sesi->kelas;
        abort_unless($kelas && $this->bolehLihat($pengguna, $kelas), 403);
        abort_unless($this->bolehUbah($pengguna, $kelas), 403);

        $mahasiswa = $kelas->mahasiswaTerdaftar();
        $absensi = Absensi::query()
            ->where('kelas_id', $kelas->id)
            ->where('pertemuan', $sesi->pertemuan)
            ->get()
            ->keyBy('mahasiswa_id');

        return view('lms.presensi.sesi', [
            'kelas' => $kelas,
            'sesi' => $sesi,
            'mahasiswa' => $mahasiswa,
            'absensi' => $absensi,
        ]);
    }

    public function tutup(Request $request, PresensiSesi $sesi): RedirectResponse
    {
        $pengguna = $request->user();
        $kelas = $sesi->kelas;
        abort_unless($kelas && $this->bolehUbah($pengguna, $kelas), 403);

        $sesi->update(['status' => 'tutup', 'ditutup_at' => now()]);

        return redirect()->route('lms.presensi.index', $kelas)->with('sukses', 'Sesi ditutup.');
    }

    public function masukForm(Request $request, PresensiSesi $sesi): View
    {
        $pengguna = $request->user();
        $kelas = $sesi->kelas;
        abort_unless($kelas && $this->bolehLihat($pengguna, $kelas), 403);
        abort_unless($pengguna->isMahasiswa(), 403);

        return view('lms.presensi.masuk', [
            'kelas' => $kelas,
            'sesi' => $sesi,
        ]);
    }

    public function masuk(Request $request, PresensiSesi $sesi): RedirectResponse
    {
        $pengguna = $request->user();
        $kelas = $sesi->kelas;
        abort_unless($kelas && $this->bolehLihat($pengguna, $kelas), 403);
        abort_unless($pengguna->isMahasiswa(), 403);

        $mahasiswa = $pengguna->mahasiswa;
        abort_if($mahasiswa === null, 403);

        if (! $sesi->buka() || $sesi->kedaluwarsa()) {
            return redirect()->route('lms.presensi.index', $kelas)->with('gagal', 'Sesi tidak aktif atau sudah berakhir.');
        }

        $percobaan = PresensiPercobaan::firstOrCreate(
            ['sesi_id' => $sesi->id, 'mahasiswa_id' => $mahasiswa->id],
            ['jumlah_salah' => 0, 'terkunci' => false]
        );

        if ($percobaan->terkunci) {
            return redirect()->route('lms.presensi.masuk', $sesi)->with('gagal', 'Anda terkunci karena terlalu banyak percobaan salah.');
        }

        $data = $request->validate([
            'kode' => ['required', 'string', 'size:6'],
        ], [], [
            'kode' => 'kode sesi',
        ]);

        if (! $sesi->cekKode($data['kode'])) {
            $percobaan->increment('jumlah_salah');
            $percobaan->refresh();
            if ($percobaan->jumlah_salah >= 5) {
                $percobaan->update(['terkunci' => true]);
            }

            return redirect()->route('lms.presensi.masuk', $sesi)->with('gagal', 'Kode sesi salah.');
        }

        $absensi = Absensi::query()
            ->where('kelas_id', $kelas->id)
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('pertemuan', $sesi->pertemuan)
            ->first();

        if ($absensi) {
            if ($absensi->status === 'hadir') {
                return redirect()->route('lms.presensi.index', $kelas)->with('sukses', 'Anda sudah tercatat hadir.');
            }

            return redirect()->route('lms.presensi.index', $kelas)->with('gagal', 'Anda sudah tercatat '.$absensi->status.'; hubungi dosen untuk perubahan.');
        }

        Absensi::create([
            'kelas_id' => $kelas->id,
            'mahasiswa_id' => $mahasiswa->id,
            'pertemuan' => $sesi->pertemuan,
            'status' => 'hadir',
            'dicatat_oleh_id' => $pengguna->id,
        ]);

        return redirect()->route('lms.presensi.index', $kelas)->with('sukses', 'Kehadiran dicatat.');
    }

    public function simpan(Request $request, PresensiSesi $sesi): RedirectResponse
    {
        $pengguna = $request->user();
        $kelas = $sesi->kelas;
        abort_unless($kelas && $this->bolehUbah($pengguna, $kelas), 403);

        $data = $request->validate([
            'status' => ['required', 'array'],
            'status.*' => ['nullable', 'in:hadir,sakit,izin,alfa'],
        ]);

        foreach ($data['status'] as $mahasiswaId => $status) {
            if (empty($status)) {
                continue;
            }

            Absensi::updateOrCreate(
                [
                    'kelas_id' => $kelas->id,
                    'mahasiswa_id' => (int) $mahasiswaId,
                    'pertemuan' => $sesi->pertemuan,
                ],
                [
                    'status' => $status,
                    'dicatat_oleh_id' => $pengguna->id,
                ]
            );
        }

        return redirect()->route('lms.presensi.sesi', $sesi)->with('sukses', 'Presensi disimpan.');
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
