<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Buku;
use App\Models\Cuti;
use App\Models\Dosen;
use App\Models\GelombangPmb;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Pembayaran;
use App\Models\Peminjaman;
use App\Models\Pengumuman;
use App\Models\PresensiPegawai;
use App\Models\Prodi;
use App\Models\Surat;
use App\Models\Tagihan;
use App\Models\TahunAkademik;
use App\Services\HonorService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, HonorService $honor): View
    {
        $pengguna = $request->user();

        $statistik = [
            'mahasiswa_aktif' => Mahasiswa::aktif()->count(),
            'dosen' => Dosen::aktif()->count(),
            'prodi' => Prodi::count(),
            'mata_kuliah' => MataKuliah::count(),
        ];

        $mahasiswaTerbaru = Mahasiswa::with('prodi')
            ->latest('id')
            ->limit(5)
            ->get();

        $ringkasanPenunjang = [
            'buku' => Buku::count(),
            'pinjaman_aktif' => Peminjaman::aktif()->count(),
            'pinjaman_terlambat' => Peminjaman::terlambat()->count(),
            'aset' => Aset::where('status', '<>', 'dihapuskan')->count(),
            'aset_baik' => Aset::where('status', '<>', 'dihapuskan')->where('kondisi', 'baik')->count(),
            'aset_rusak_ringan' => Aset::where('status', '<>', 'dihapuskan')->where('kondisi', 'rusak_ringan')->count(),
            'aset_rusak_berat' => Aset::where('status', '<>', 'dihapuskan')->where('kondisi', 'rusak_berat')->count(),
            'surat_bulan_ini' => Surat::query()
                ->whereMonth('tanggal', now()->month)
                ->whereYear('tanggal', now()->year)
                ->count(),
            'pengumuman_terbit' => Pengumuman::untukPengguna($pengguna)->count(),
        ];

        $pengumumanAktif = Pengumuman::query()
            ->untukPengguna($pengguna)
            ->orderByDesc('tanggal_mulai')
            ->limit(5)
            ->get();

        $tahunAkademikAktif = TahunAkademik::aktif()->first();
        $hariIni = strtolower(Carbon::now()->locale('id')->dayName);

        return view('dashboard', [
            'statistik' => $statistik,
            'mahasiswaTerbaru' => $mahasiswaTerbaru,
            'tahunAkademikAktif' => $tahunAkademikAktif,
            'ringkasanPenunjang' => $ringkasanPenunjang,
            'pengumumanAktif' => $pengumumanAktif,
            'widgetMahasiswa' => $pengguna->isMahasiswa() ? $this->widgetMahasiswa($pengguna->mahasiswa, $tahunAkademikAktif, $hariIni) : null,
            'widgetDosen' => $pengguna->isDosen() ? $this->widgetDosen($pengguna->dosen, $tahunAkademikAktif, $hariIni, $honor) : null,
            'widgetKeuangan' => $pengguna->isAdminKeuangan() ? $this->widgetKeuangan() : null,
            'widgetSdm' => $pengguna->isAdminSdm() ? $this->widgetSdm() : null,
            'widgetPmb' => $pengguna->isAdminPmb() ? $this->widgetPmb() : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function widgetMahasiswa(?Mahasiswa $mahasiswa, ?TahunAkademik $tahunAktif, string $hariIni): array
    {
        if ($mahasiswa === null) {
            return [
                'jadwal' => collect(),
                'krs' => null,
                'tagihan' => ['jumlah' => 0, 'total' => 0.0],
            ];
        }

        $krs = Krs::with(['tahunAkademik', 'items'])
            ->where('mahasiswa_id', $mahasiswa->id)
            ->when($tahunAktif, fn ($query) => $query->where('tahun_akademik_id', $tahunAktif->id))
            ->latest('id')
            ->first();

        $kelasIds = $krs?->items->pluck('kelas_id') ?? collect();

        $jadwal = Kelas::with(['mataKuliah', 'dosen', 'tahunAkademik'])
            ->whereIn('id', $kelasIds)
            ->where('hari', $hariIni)
            ->orderBy('jam_mulai')
            ->get();

        $tagihan = Tagihan::with('pembayaran')
            ->where('mahasiswa_id', $mahasiswa->id)
            ->belumLunas()
            ->get();

        return [
            'jadwal' => $jadwal,
            'krs' => $krs,
            'tagihan' => [
                'jumlah' => $tagihan->count(),
                'total' => (float) $tagihan->sum(fn (Tagihan $item) => $item->sisa()),
            ],
            'hari_ini' => ucfirst($hariIni),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function widgetDosen(?Dosen $dosen, ?TahunAkademik $tahunAktif, string $hariIni, HonorService $honor): array
    {
        if ($dosen === null) {
            return [
                'kelas' => collect(),
                'jadwal' => collect(),
                'honor' => null,
            ];
        }

        $kelas = Kelas::with(['mataKuliah', 'tahunAkademik'])
            ->where('dosen_id', $dosen->id)
            ->when($tahunAktif, fn ($query) => $query->where('tahun_akademik_id', $tahunAktif->id))
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->get();

        $honorBaris = $tahunAktif
            ? $honor->rekap($tahunAktif, null, $dosen->id)->first()
            : null;

        return [
            'kelas' => $kelas,
            'jadwal' => $kelas->where('hari', $hariIni)->values(),
            'honor' => $honorBaris,
            'hari_ini' => ucfirst($hariIni),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function widgetKeuangan(): array
    {
        $tunggakan = Tagihan::with('pembayaran')
            ->belumLunas()
            ->get();

        return [
            'tunggakan_jumlah' => $tunggakan->count(),
            'tunggakan_total' => (float) $tunggakan->sum(fn (Tagihan $item) => $item->sisa()),
            'pembayaran_terbaru' => Pembayaran::with(['tagihan.mahasiswa', 'tagihan.jenisTagihan'])
                ->orderByDesc('tanggal_bayar')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function widgetSdm(): array
    {
        $presensiHariIni = PresensiPegawai::whereDate('tanggal', today())->get();

        return [
            'presensi' => [
                'tercatat' => $presensiHariIni->count(),
                'hadir' => $presensiHariIni->whereIn('status', ['hadir', 'telat'])->count(),
                'telat' => $presensiHariIni->where('status', 'telat')->count(),
                'alfa' => $presensiHariIni->where('status', 'alfa')->count(),
            ],
            'cuti_menunggu' => Cuti::with(['pegawai', 'jenisCuti'])
                ->where('status', 'diajukan')
                ->orderBy('tanggal_mulai')
                ->limit(5)
                ->get(),
            'cuti_menunggu_jumlah' => Cuti::where('status', 'diajukan')->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function widgetPmb(): array
    {
        return [
            'gelombang' => GelombangPmb::withCount('pendaftaran')
                ->orderByDesc('tahun')
                ->orderByDesc('tanggal_buka')
                ->get(),
        ];
    }
}
