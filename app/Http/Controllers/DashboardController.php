<?php

namespace App\Http\Controllers;

use App\Models\AmiTemuan;
use App\Models\AmiTugas;
use App\Models\Aset;
use App\Models\Buku;
use App\Models\CatatanPerwalian;
use App\Models\Cuti;
use App\Models\Dosen;
use App\Models\EksemplarBuku;
use App\Models\ForumTopik;
use App\Models\GelombangPmb;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\Kuis;
use App\Models\KuisPercobaan;
use App\Models\LmsBaca;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Pembayaran;
use App\Models\Peminjaman;
use App\Models\PengumpulanTugas;
use App\Models\Pengumuman;
use App\Models\PresensiPegawai;
use App\Models\PresensiSesi;
use App\Models\Prodi;
use App\Models\ReservasiPerpustakaan;
use App\Models\Rtm;
use App\Models\SpmiDokumen;
use App\Models\SpmiSiklus;
use App\Models\SpmiStandar;
use App\Models\Surat;
use App\Models\Tagihan;
use App\Models\TahunAkademik;
use App\Models\Tugas;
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
            'widgetMutu' => $pengguna->isAdminSpmi() ? $this->widgetMutu() : null,
            'widgetPerpustakaan' => $pengguna->isPustakawan() ? $this->widgetPerpustakaan($ringkasanPenunjang) : null,
        ]);
    }

    /**
     * Ringkasan operasional perpustakaan memakai query agregat ringan.
     *
     * @param  array<string, int>  $ringkasanPenunjang
     * @return array<string, int|float>
     */
    private function widgetPerpustakaan(array $ringkasanPenunjang): array
    {
        $statEksemplar = EksemplarBuku::query()
            ->whereHas('buku')
            ->selectRaw("
                SUM(CASE WHEN status != 'dihentikan' THEN 1 ELSE 0 END) as total_aktif,
                SUM(CASE WHEN status = 'tersedia' THEN 1 ELSE 0 END) as tersedia,
                SUM(CASE WHEN status = 'dipinjam' THEN 1 ELSE 0 END) as dipinjam
            ")
            ->first();

        $stokTanpaEksemplar = Buku::query()
            ->doesntHave('eksemplar')
            ->selectRaw('COALESCE(SUM(jumlah_salinan), 0) as total_salinan, COALESCE(SUM(salinan_tersedia), 0) as tersedia')
            ->first();

        $statDenda = Peminjaman::query()
            ->where('denda', '>', 0)
            ->where('denda_dibebaskan', false)
            ->whereColumn('denda_dibayar', '<', 'denda')
            ->selectRaw('COUNT(*) as jumlah_kasus, COALESCE(SUM(denda - denda_dibayar), 0) as total_nominal')
            ->first();

        $eksemplarTotal = (int) ($statEksemplar->total_aktif ?? 0) + (int) ($stokTanpaEksemplar->total_salinan ?? 0);
        $eksemplarTersedia = (int) ($statEksemplar->tersedia ?? 0) + (int) ($stokTanpaEksemplar->tersedia ?? 0);

        return [
            'koleksi' => (int) ($ringkasanPenunjang['buku'] ?? 0),
            'eksemplar_total' => $eksemplarTotal,
            'eksemplar_tersedia' => $eksemplarTersedia,
            'dipinjam' => (int) ($ringkasanPenunjang['pinjaman_aktif'] ?? 0),
            'terlambat' => (int) ($ringkasanPenunjang['pinjaman_terlambat'] ?? 0),
            'reservasi_menunggu' => ReservasiPerpustakaan::query()->menunggu()->count(),
            'denda_belum_lunas_jumlah' => (int) ($statDenda->jumlah_kasus ?? 0),
            'denda_belum_lunas_total' => (float) ($statDenda->total_nominal ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function widgetMutu(): array
    {
        $akreditasi = Prodi::with('akreditasiTerbaru')->get()
            ->map(fn (Prodi $prodi) => $prodi->akreditasiTerbaru)
            ->filter(fn ($item) => $item !== null && in_array($item->status_peringatan, ['segera', 'kritis', 'kedaluwarsa'], true));

        return [
            'standar_aktif' => SpmiStandar::where('is_aktif', true)->count(),
            'dokumen_berlaku' => SpmiDokumen::where('status', 'berlaku')->count(),
            'siklus_berjalan' => SpmiSiklus::where('status', 'berjalan')->count(),
            'temuan_terbuka' => AmiTemuan::whereIn('status', ['terbuka', 'dalam_perbaikan'])->count(),
            'temuan_selesai' => AmiTemuan::where('status', 'selesai')->count(),
            'akreditasi_hampir_habis' => $akreditasi->count(),
            'jadwal_audit' => AmiTugas::with(['auditor', 'periode'])
                ->whereDate('tanggal', '>=', today())
                ->orderBy('tanggal')
                ->limit(3)
                ->get(),
            'jadwal_rtm' => Rtm::whereDate('tanggal', '>=', today())->orderBy('tanggal')->limit(3)->get(),
        ];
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
                'hari_ini' => ucfirst($hariIni),
                'kelas' => collect(),
                'tugasBelum' => [],
                'kuisBelum' => [],
                'forumBelum' => [],
                'presensiBuka' => [],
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

        $kelasSaya = Kelas::with(['mataKuliah', 'dosen', 'tahunAkademik'])
            ->whereIn('id', $kelasIds)
            ->orderBy('id')
            ->get();

        $tugasBelum = [];
        $kuisBelum = [];
        $forumBelum = [];
        $presensiBuka = [];
        foreach ($kelasSaya as $kelasItem) {
            $tugasIds = Tugas::query()
                ->where('kelas_id', $kelasItem->id)
                ->where('status', 'terbit')
                ->pluck('id');
            $terkumpul = PengumpulanTugas::query()
                ->where('mahasiswa_id', $mahasiswa?->id)
                ->whereIn('tugas_id', $tugasIds)
                ->pluck('tugas_id');
            $tugasBelum[$kelasItem->id] = $tugasIds->diff($terkumpul)->count();

            $kuisIds = Kuis::query()
                ->where('kelas_id', $kelasItem->id)
                ->where('status', 'terbit')
                ->pluck('id');
            $selesaiKuis = KuisPercobaan::query()
                ->where('mahasiswa_id', $mahasiswa?->id)
                ->whereIn('kuis_id', $kuisIds)
                ->whereNotNull('selesai_at')
                ->pluck('kuis_id')
                ->unique();
            $kuisBelum[$kelasItem->id] = $kuisIds->diff($selesaiKuis)->count();

            $forumIds = ForumTopik::query()
                ->where('kelas_id', $kelasItem->id)
                ->pluck('id');
            $bacaForum = LmsBaca::query()
                ->where('user_id', auth()->id())
                ->where('jenis', 'forum_topik')
                ->whereIn('item_id', $forumIds)
                ->pluck('item_id');
            $forumBelum[$kelasItem->id] = $forumIds->diff($bacaForum)->count();

            $presensiBuka[$kelasItem->id] = PresensiSesi::query()
                ->where('kelas_id', $kelasItem->id)
                ->where('status', 'buka')
                ->count();
        }

        return [
            'jadwal' => $jadwal,
            'krs' => $krs,
            'tagihan' => [
                'jumlah' => $tagihan->count(),
                'total' => (float) $tagihan->sum(fn (Tagihan $item) => $item->sisa()),
            ],
            'hari_ini' => ucfirst($hariIni),
            'kelas' => $kelasSaya,
            'tugasBelum' => $tugasBelum,
            'kuisBelum' => $kuisBelum,
            'forumBelum' => $forumBelum,
            'presensiBuka' => $presensiBuka,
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
                'hari_ini' => ucfirst($hariIni ?? ''),
                'catatan_terbuka' => 0,
                'mahasiswa_tanpa_catatan' => 0,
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

        $catatanTerbuka = CatatanPerwalian::query()
            ->where('dosen_wali_id', $dosen->id)
            ->where('status_tindak_lanjut', 'terbuka')
            ->count();

        $mahasiswaTanpaCatatan = Mahasiswa::query()
            ->where('dosen_wali_id', $dosen->id)
            ->whereDoesntHave('catatanPerwalian')
            ->count();

        return [
            'kelas' => $kelas,
            'jadwal' => $kelas->where('hari', $hariIni)->values(),
            'honor' => $honorBaris,
            'hari_ini' => ucfirst($hariIni),
            'catatan_terbuka' => $catatanTerbuka,
            'mahasiswa_tanpa_catatan' => $mahasiswaTanpaCatatan,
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
