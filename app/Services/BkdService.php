<?php

namespace App\Services;

use App\Models\BkdKegiatan;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\LkdKegiatan;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\RiwayatJabatan;
use App\Models\Skripsi;
use App\Models\TahunAkademik;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BkdService
{
    public const SKS_MIN = 12.0;

    public const SKS_MAKS = 16.0;

    public const MAKS_BIMBINGAN_UTAMA = 10;

    public function __construct(private readonly LaporanPengajarService $laporan) {}

    /**
     * Bobot SKS BKD dari Pengaturan Sistem.
     *
     * @return array{sks_pembimbing1:float, sks_pembimbing2:float, sks_penguji:float, sks_tugas:float}
     */
    public function bobot(): array
    {
        return PengaturanSistem::aktif()->bkdConfig();
    }

    /**
     * Susun lembar BKD satu dosen untuk satu semester.
     *
     * @return array<string, mixed>
     */
    public function lembar(Dosen $dosen, ?int $tahunAkademikId): array
    {
        $dosen->loadMissing([
            'prodi',
            'pegawai.unitKerja',
            'pegawai.jabatan',
            'pegawai.riwayatJabatan.jabatan',
            'pegawai.riwayatJabatan.unitKerja',
        ]);

        $bobot = $this->bobot();

        $pengajaran = $this->laporan->laporanUntukDosen($dosen, $tahunAkademikId, 'pengajaran');
        $bimbingan = $this->laporan->laporanUntukDosen($dosen, $tahunAkademikId, 'bimbingan');
        $penguji = $this->laporan->laporanUntukDosen($dosen, $tahunAkademikId, 'penguji');
        $tugas = $this->laporan->laporanUntukDosen($dosen, $tahunAkademikId, 'tugas');

        $kegiatan = BkdKegiatan::query()
            ->where('dosen_id', $dosen->id)
            ->tahunAkademik($tahunAkademikId)
            ->with('tahunAkademik')
            ->orderBy('jenis')
            ->orderByDesc('id')
            ->get();

        $kegiatanPerJenis = collect(BkdKegiatan::JENIS)
            ->mapWithKeys(fn (string $label, string $jenis) => [$jenis => $kegiatan->where('jenis', $jenis)->values()]);

        $lkd = LkdKegiatan::query()
            ->where('dosen_id', $dosen->id)
            ->tahunAkademik($tahunAkademikId)
            ->with('verifikator')
            ->orderBy('jenis')
            ->orderByDesc('id')
            ->get();

        $lkdPerJenis = collect(LkdKegiatan::JENIS)
            ->mapWithKeys(fn (string $label, string $jenis) => [$jenis => $lkd->where('jenis', $jenis)->values()]);

        $lkdSksMemenuhi = round((float) $lkd->where('status_verifikasi', 'memenuhi')->sum('jumlah_sks'), 2);
        $lkdSksTidakMemenuhi = round((float) $lkd->where('status_verifikasi', 'tidak_memenuhi')->sum('jumlah_sks'), 2);
        $lkdSksBelum = round((float) $lkd->where('status_verifikasi', 'belum')->sum('jumlah_sks'), 2);
        $lkdPemenuhan = $this->pemenuhanLkd($lkdSksMemenuhi);

        $sksPengajaran = (float) ($pengajaran['ringkasan']['total_sks'] ?? 0);
        $sksJenis = [];
        foreach (array_keys(BkdKegiatan::JENIS) as $jenis) {
            $sksJenis[$jenis] = round((float) $kegiatan->where('jenis', $jenis)->sum('jumlah_sks'), 2);
        }
        $sksKegiatanManual = round((float) array_sum($sksJenis), 2);

        $barisBimbingan = collect($bimbingan['baris']);
        $jumlahPembimbing1 = $this->hitungMahasiswaUnik(
            $barisBimbingan->where('peran_ke', 1)->where('status', '!=', 'ditolak'),
        );
        $jumlahPembimbing2 = $this->hitungMahasiswaUnik(
            $barisBimbingan->where('peran_ke', 2)->where('status', '!=', 'ditolak'),
        );
        $sksPembimbing1 = round($jumlahPembimbing1 * $bobot['sks_pembimbing1'], 2);
        $sksPembimbing2 = round($jumlahPembimbing2 * $bobot['sks_pembimbing2'], 2);
        $sksBimbingan = round($sksPembimbing1 + $sksPembimbing2, 2);

        $barisPenguji = collect($penguji['baris']);
        $jumlahPengujiSidang = $this->hitungMahasiswaUnik($barisPenguji->where('sudah_sidang', true));
        $sksPenguji = round($jumlahPengujiSidang * $bobot['sks_penguji'], 2);

        $jumlahTugasAktif = (int) ($tugas['ringkasan']['jumlah_struktural_aktif'] ?? 0);
        $sksTugas = round($jumlahTugasAktif * $bobot['sks_tugas'], 2);

        $totalSks = round($sksPengajaran + $sksKegiatanManual + $sksBimbingan + $sksPenguji + $sksTugas, 2);
        $status = $this->statusBeban($totalSks);
        $peringatan = $jumlahPembimbing1 > self::MAKS_BIMBINGAN_UTAMA
            ? 'Jumlah mahasiswa bimbingan utama '.$jumlahPembimbing1.' melebihi batas '.self::MAKS_BIMBINGAN_UTAMA.' mahasiswa (Pasal 30 Permendikbud 3/2020). Ini hanya peringatan dan tidak memblokir data.'
            : null;

        $ringkasan = [
            'sks_pengajaran' => round($sksPengajaran, 2),
            'sks_kegiatan_manual' => $sksKegiatanManual,
            'sks_penelitian' => $sksJenis['penelitian'],
            'sks_pengabdian' => $sksJenis['pengabdian'],
            'sks_penunjang' => $sksJenis['penunjang'],
            'sks_pembimbing1' => $sksPembimbing1,
            'sks_pembimbing2' => $sksPembimbing2,
            'sks_bimbingan' => $sksBimbingan,
            'sks_penguji' => $sksPenguji,
            'sks_tugas' => $sksTugas,
            'total_sks' => $totalSks,
            'status_beban' => $status,
            'status_beban_label' => $this->labelStatusBeban($status),
            'batas_min_sks' => self::SKS_MIN,
            'batas_maks_sks' => self::SKS_MAKS,
            'peringatan_pembimbing_utama' => $peringatan,
            'bobot' => $bobot,
            'per_jenis' => array_merge(['pengajaran' => round($sksPengajaran, 2)], $sksJenis),
            'jumlah_kegiatan' => $kegiatan->count(),
            'bimbingan_aktif' => (int) ($bimbingan['ringkasan']['total_aktif'] ?? 0),
            'bimbingan_selesai' => (int) ($bimbingan['ringkasan']['total_selesai'] ?? 0),
            'sesi_bimbingan' => (int) ($bimbingan['ringkasan']['sesi_disetujui'] ?? 0),
            'jumlah_pembimbing1' => $jumlahPembimbing1,
            'jumlah_pembimbing2' => $jumlahPembimbing2,
            'sidang_penguji' => (int) ($penguji['ringkasan']['total_sidang'] ?? 0),
            'jumlah_penguji_sidang' => $jumlahPengujiSidang,
            'tugas_struktural_aktif' => $jumlahTugasAktif,
            'lkd_sks_memenuhi' => $lkdPemenuhan['sks_memenuhi'],
            'lkd_sks_terpenuhi' => $lkdPemenuhan['sks_terpenuhi'],
            'lkd_sks_kinerja_lebih' => $lkdPemenuhan['sks_kinerja_lebih'],
            'lkd_sks_tidak_memenuhi' => $lkdSksTidakMemenuhi,
            'lkd_sks_belum' => $lkdSksBelum,
            'lkd_jumlah' => $lkd->count(),
            'lkd_jumlah_belum' => $lkd->where('status_verifikasi', 'belum')->count(),
            'lkd_jumlah_memenuhi' => $lkd->where('status_verifikasi', 'memenuhi')->count(),
            'lkd_jumlah_tidak_memenuhi' => $lkd->where('status_verifikasi', 'tidak_memenuhi')->count(),
        ];

        $tahunAkademik = $tahunAkademikId !== null ? TahunAkademik::find($tahunAkademikId) : null;

        return [
            'dosen' => $dosen,
            'tahun_akademik' => $tahunAkademik,
            'pengajaran' => [
                'baris' => $pengajaran['baris'],
                'ringkasan' => $pengajaran['ringkasan'],
            ],
            'bimbingan' => [
                'baris' => $bimbingan['baris'],
                'ringkasan' => $bimbingan['ringkasan'],
            ],
            'penguji' => [
                'baris' => $penguji['baris'],
                'ringkasan' => $penguji['ringkasan'],
            ],
            'tugas' => [
                'baris' => $tugas['baris'],
                'ringkasan' => $tugas['ringkasan'],
            ],
            'kegiatan' => $kegiatan,
            'kegiatan_per_jenis' => $kegiatanPerJenis,
            'lkd' => $lkd,
            'lkd_per_jenis' => $lkdPerJenis,
            'ringkasan' => $ringkasan,
            'unit_kerja' => $dosen->pegawai?->unitKerja?->nama ?? '-',
            'jabatan_struktural_aktif' => $tugas['ringkasan']['struktural_aktif'] ?? '-',
        ];
    }

    /**
     * Rekap total SKS BKD seluruh dosen sesuai filter.
     *
     * @param  array{prodi_id:int|null, tahun_akademik_id:int|null, dosen_id:int|null}  $filter
     * @return array{baris:Collection<int, array<string, mixed>>, ringkasan:array<string, int|float>}
     */
    public function rekap(array $filter): array
    {
        $bobot = $this->bobot();

        $daftarDosen = Dosen::query()
            ->with(['prodi', 'pegawai.riwayatJabatan.jabatan'])
            ->when($filter['prodi_id'] !== null, fn ($query) => $query->where('prodi_id', $filter['prodi_id']))
            ->when($filter['dosen_id'] !== null, fn ($query) => $query->where('id', $filter['dosen_id']))
            ->orderBy('nama')
            ->get();

        $dosenIds = $daftarDosen->pluck('id');

        $sksPengajaran = $dosenIds->isEmpty()
            ? collect()
            : Kelas::query()
                ->with('mataKuliah')
                ->whereIn('dosen_id', $dosenIds)
                ->when($filter['tahun_akademik_id'] !== null, fn ($query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']))
                ->get()
                ->groupBy('dosen_id')
                ->map(fn (Collection $kelas) => (int) $kelas->sum(fn (Kelas $item) => (int) ($item->mataKuliah?->sks ?? 0)));

        $kegiatan = $dosenIds->isEmpty()
            ? collect()
            : BkdKegiatan::query()
                ->whereIn('dosen_id', $dosenIds)
                ->tahunAkademik($filter['tahun_akademik_id'])
                ->get();

        $sksJenis = [];
        foreach ($kegiatan as $item) {
            $sksJenis[$item->dosen_id][$item->jenis] = ($sksJenis[$item->dosen_id][$item->jenis] ?? 0) + (float) $item->jumlah_sks;
        }

        $lkdDosen = $dosenIds->isEmpty()
            ? collect()
            : LkdKegiatan::query()
                ->whereIn('dosen_id', $dosenIds)
                ->tahunAkademik($filter['tahun_akademik_id'])
                ->get();

        $lkdMemenuhi = [];
        $lkdBelum = [];
        foreach ($lkdDosen as $item) {
            if ($item->status_verifikasi === 'memenuhi') {
                $lkdMemenuhi[$item->dosen_id] = ($lkdMemenuhi[$item->dosen_id] ?? 0) + (float) $item->jumlah_sks;
            } elseif ($item->status_verifikasi === 'belum') {
                $lkdBelum[$item->dosen_id] = ($lkdBelum[$item->dosen_id] ?? 0) + 1;
            }
        }

        $pembimbing1Sets = [];
        $pembimbing2Sets = [];
        $pengujiSets = [];

        if ($dosenIds->isNotEmpty()) {
            $daftarSkripsiBimbingan = Skripsi::query()
                ->where(function ($query) use ($dosenIds): void {
                    $query->whereIn('dosen_pembimbing1_id', $dosenIds)
                        ->orWhereIn('dosen_pembimbing2_id', $dosenIds);
                })
                ->when($filter['tahun_akademik_id'] !== null, fn ($query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']))
                ->get(['id', 'mahasiswa_id', 'dosen_pembimbing1_id', 'dosen_pembimbing2_id', 'status']);

            foreach ($daftarSkripsiBimbingan as $skripsi) {
                if ($skripsi->status === 'ditolak') {
                    continue;
                }

                $kunciMahasiswa = $skripsi->mahasiswa_id ?? 'skripsi:'.$skripsi->id;

                if ($skripsi->dosen_pembimbing1_id !== null && $dosenIds->contains($skripsi->dosen_pembimbing1_id)) {
                    $pembimbing1Sets[$skripsi->dosen_pembimbing1_id][$kunciMahasiswa] = true;
                }
                if ($skripsi->dosen_pembimbing2_id !== null && $dosenIds->contains($skripsi->dosen_pembimbing2_id)) {
                    $pembimbing2Sets[$skripsi->dosen_pembimbing2_id][$kunciMahasiswa] = true;
                }
            }

            $daftarSkripsiPenguji = Skripsi::query()
                ->whereNotNull('tanggal_sidang')
                ->where(function ($query) use ($dosenIds): void {
                    $query->whereIn('dosen_penguji1_id', $dosenIds)
                        ->orWhereIn('dosen_penguji2_id', $dosenIds)
                        ->orWhereIn('dosen_penguji3_id', $dosenIds);
                })
                ->when($filter['tahun_akademik_id'] !== null, fn ($query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']))
                ->get(['id', 'mahasiswa_id', 'dosen_penguji1_id', 'dosen_penguji2_id', 'dosen_penguji3_id']);

            foreach ($daftarSkripsiPenguji as $skripsi) {
                $kunciMahasiswa = $skripsi->mahasiswa_id ?? 'skripsi:'.$skripsi->id;

                foreach (['dosen_penguji1_id', 'dosen_penguji2_id', 'dosen_penguji3_id'] as $kolom) {
                    $dosenId = $skripsi->{$kolom};
                    if ($dosenId !== null && $dosenIds->contains($dosenId)) {
                        $pengujiSets[$dosenId][$kunciMahasiswa] = true;
                    }
                }
            }
        }

        $baris = $daftarDosen->map(function (Dosen $dosen) use ($sksPengajaran, $sksJenis, $lkdMemenuhi, $lkdBelum, $pembimbing1Sets, $pembimbing2Sets, $pengujiSets, $bobot): array {
            $pengajaran = (float) ($sksPengajaran[$dosen->id] ?? 0);
            $penelitian = round((float) ($sksJenis[$dosen->id]['penelitian'] ?? 0), 2);
            $pengabdian = round((float) ($sksJenis[$dosen->id]['pengabdian'] ?? 0), 2);
            $penunjang = round((float) ($sksJenis[$dosen->id]['penunjang'] ?? 0), 2);

            $jumlahPembimbing1 = count($pembimbing1Sets[$dosen->id] ?? []);
            $jumlahPembimbing2 = count($pembimbing2Sets[$dosen->id] ?? []);
            $sksPembimbing1 = round($jumlahPembimbing1 * $bobot['sks_pembimbing1'], 2);
            $sksPembimbing2 = round($jumlahPembimbing2 * $bobot['sks_pembimbing2'], 2);
            $sksBimbingan = round($sksPembimbing1 + $sksPembimbing2, 2);

            $jumlahPengujiSidang = count($pengujiSets[$dosen->id] ?? []);
            $sksPenguji = round($jumlahPengujiSidang * $bobot['sks_penguji'], 2);

            $jumlahTugasAktif = $this->jumlahStrukturalAktif($dosen);
            $sksTugas = round($jumlahTugasAktif * $bobot['sks_tugas'], 2);

            $totalSks = round($pengajaran + $penelitian + $pengabdian + $penunjang + $sksBimbingan + $sksPenguji + $sksTugas, 2);
            $status = $this->statusBeban($totalSks);

            $lkdPemenuhan = $this->pemenuhanLkd((float) ($lkdMemenuhi[$dosen->id] ?? 0));

            return [
                'dosen_id' => $dosen->id,
                'nidn' => $dosen->nidn,
                'nama' => $dosen->nama,
                'prodi' => $dosen->prodi?->nama ?? '-',
                'jabatan_akademik' => $dosen->jabatan_akademik ?? '-',
                'sks_pengajaran' => $pengajaran,
                'sks_penelitian' => $penelitian,
                'sks_pengabdian' => $pengabdian,
                'sks_penunjang' => $penunjang,
                'sks_pembimbing1' => $sksPembimbing1,
                'sks_pembimbing2' => $sksPembimbing2,
                'sks_bimbingan' => $sksBimbingan,
                'jumlah_pembimbing1' => $jumlahPembimbing1,
                'jumlah_pembimbing2' => $jumlahPembimbing2,
                'sks_penguji' => $sksPenguji,
                'jumlah_penguji_sidang' => $jumlahPengujiSidang,
                'sks_tugas' => $sksTugas,
                'jumlah_tugas_aktif' => $jumlahTugasAktif,
                'total_sks' => $totalSks,
                'status_beban' => $status,
                'status_beban_label' => $this->labelStatusBeban($status),
                'lkd_sks_memenuhi' => $lkdPemenuhan['sks_memenuhi'],
                'lkd_sks_terpenuhi' => $lkdPemenuhan['sks_terpenuhi'],
                'lkd_sks_kinerja_lebih' => $lkdPemenuhan['sks_kinerja_lebih'],
                'lkd_jumlah_belum' => $lkdBelum[$dosen->id] ?? 0,
            ];
        })->values();

        return [
            'baris' => $baris,
            'ringkasan' => [
                'total_dosen' => $baris->count(),
                'sks_pengajaran' => round((float) $baris->sum('sks_pengajaran'), 2),
                'sks_penelitian' => round((float) $baris->sum('sks_penelitian'), 2),
                'sks_pengabdian' => round((float) $baris->sum('sks_pengabdian'), 2),
                'sks_penunjang' => round((float) $baris->sum('sks_penunjang'), 2),
                'sks_pembimbing1' => round((float) $baris->sum('sks_pembimbing1'), 2),
                'sks_pembimbing2' => round((float) $baris->sum('sks_pembimbing2'), 2),
                'sks_bimbingan' => round((float) $baris->sum('sks_bimbingan'), 2),
                'sks_penguji' => round((float) $baris->sum('sks_penguji'), 2),
                'sks_tugas' => round((float) $baris->sum('sks_tugas'), 2),
                'total_sks' => round((float) $baris->sum('total_sks'), 2),
                'lkd_sks_memenuhi' => round((float) $baris->sum('lkd_sks_memenuhi'), 2),
                'lkd_sks_terpenuhi' => round((float) $baris->sum('lkd_sks_terpenuhi'), 2),
                'lkd_sks_kinerja_lebih' => round((float) $baris->sum('lkd_sks_kinerja_lebih'), 2),
                'lkd_jumlah_belum' => (int) $baris->sum('lkd_jumlah_belum'),
            ],
        ];
    }

    /**
     * Hitungan pemenuhan LKD: SKS memenuhi mentok di SKS_MAKS (16), sisanya kinerja lebih.
     *
     * @return array{sks_memenuhi:float, sks_terpenuhi:float, sks_kinerja_lebih:float}
     */
    public function pemenuhanLkd(float $sksMemenuhi): array
    {
        $memenuhi = round($sksMemenuhi, 2);

        return [
            'sks_memenuhi' => $memenuhi,
            'sks_terpenuhi' => round(min($memenuhi, self::SKS_MAKS), 2),
            'sks_kinerja_lebih' => round(max(0, $memenuhi - self::SKS_MAKS), 2),
        ];
    }

    public function statusBeban(float $sks): string
    {
        if ($sks < self::SKS_MIN) {
            return 'kurang';
        }

        if ($sks > self::SKS_MAKS) {
            return 'lebih';
        }

        return 'memenuhi';
    }

    public function labelStatusBeban(string $status): string
    {
        return match ($status) {
            'kurang' => 'Kurang',
            'lebih' => 'Lebih',
            default => 'Memenuhi',
        };
    }

    /**
     * @param  array{prodi_id:int|null, tahun_akademik_id:int|null, dosen_id:int|null}  $filter
     */
    public function teksFilterRekap(array $filter): string
    {
        $bagian = [];

        if ($filter['tahun_akademik_id'] !== null) {
            $bagian[] = 'Tahun Akademik: '.(TahunAkademik::find($filter['tahun_akademik_id'])?->label ?? '-');
        } else {
            $bagian[] = 'Semua Tahun Akademik';
        }

        if ($filter['prodi_id'] !== null) {
            $bagian[] = 'Prodi: '.(Prodi::find($filter['prodi_id'])?->nama ?? '-');
        } else {
            $bagian[] = 'Semua Prodi';
        }

        return implode(' · ', $bagian);
    }

    public function namaBerkasLembar(string $ekstensi, Dosen $dosen, ?TahunAkademik $tahunAkademik): string
    {
        $slugDosen = Str::slug($dosen->nidn ?: $dosen->nama) ?: 'dosen';
        $slugTa = $tahunAkademik !== null ? '-'.Str::slug($tahunAkademik->tahun.'-'.$tahunAkademik->semester) : '';

        return 'lembar-bkd-'.$slugDosen.$slugTa.'-'.now()->format('Y-m-d').'.'.$ekstensi;
    }

    /**
     * @param  array{prodi_id:int|null, tahun_akademik_id:int|null, dosen_id:int|null}  $filter
     */
    public function namaBerkasRekap(string $ekstensi, array $filter): string
    {
        $slugTa = '';

        if ($filter['tahun_akademik_id'] !== null) {
            $ta = TahunAkademik::find($filter['tahun_akademik_id']);
            if ($ta !== null) {
                $slugTa = '-'.Str::slug($ta->tahun.'-'.$ta->semester);
            }
        }

        $slugProdi = '';
        if ($filter['prodi_id'] !== null) {
            $prodi = Prodi::find($filter['prodi_id']);
            if ($prodi !== null) {
                $slugProdi = '-'.Str::slug($prodi->nama);
            }
        }

        return 'rekap-bkd'.$slugTa.$slugProdi.'-'.now()->format('Y-m-d').'.'.$ekstensi;
    }

    private function hitungMahasiswaUnik(Collection $baris): int
    {
        return $baris
            ->map(fn (array $item) => $item['mahasiswa_id'] ?? ('skripsi:'.($item['skripsi_id'] ?? '')))
            ->unique()
            ->count();
    }

    private function jumlahStrukturalAktif(Dosen $dosen): int
    {
        $pegawai = $dosen->pegawai;

        if ($pegawai === null) {
            return 0;
        }

        return $pegawai->riwayatJabatan
            ->filter(function (RiwayatJabatan $item): bool {
                return $item->tanggal_selesai === null
                    || $item->tanggal_selesai->toDateString() >= today()->toDateString();
            })
            ->map(fn (RiwayatJabatan $item) => $item->jabatan?->nama ?? '-')
            ->unique()
            ->count();
    }
}
