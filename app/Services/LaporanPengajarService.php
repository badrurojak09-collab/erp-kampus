<?php

namespace App\Services;

use App\Models\Absensi;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Prodi;
use App\Models\RiwayatJabatan;
use App\Models\Skripsi;
use App\Models\SkripsiBimbingan;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Options as CsvWriterOptions;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Options as XlsxWriterOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanPengajarService
{
    /**
     * Daftar bagian laporan pengajar.
     *
     * @var array<string, string>
     */
    public const BAGIAN = [
        'pengajaran' => 'Pengajaran',
        'bimbingan' => 'Bimbingan',
        'penguji' => 'Penguji',
        'tugas' => 'Tugas Tambahan',
    ];

    /**
     * Awalan nama berkas ekspor per bagian.
     *
     * @var array<string, string>
     */
    private const PREFIX_BERKAS = [
        'pengajaran' => 'laporan-pengajaran',
        'bimbingan' => 'laporan-bimbingan',
        'penguji' => 'laporan-penguji',
        'tugas' => 'laporan-tugas-tambahan',
    ];

    /**
     * Header kolom untuk ekspor XLSX dan CSV.
     *
     * @var array<int, string>
     */
    private const HEADER_EKSPOR = [
        'NIDN',
        'Nama Dosen',
        'Prodi Dosen',
        'Jabatan Akademik',
        'Pendidikan',
        'Tahun Akademik',
        'Kode Kelas',
        'Kode MK',
        'Mata Kuliah',
        'SKS',
        'Prodi MK',
        'Hari / Jam',
        'Ruang',
        'Kapasitas',
        'Jumlah Mahasiswa',
        'Pertemuan Absensi',
        'Kehadiran (%)',
        'Status Nilai',
    ];

    /**
     * ID tahun akademik yang sedang aktif saat ini.
     */
    public function tahunAkademikAktifId(): ?int
    {
        return TahunAkademik::query()
            ->aktif()
            ->orderByDesc('tahun')
            ->orderByDesc('semester')
            ->orderByDesc('id')
            ->value('id');
    }

    /**
     * Normalisasi parameter filter sesuai hak akses pengguna.
     *
     * @param  array<string, mixed>  $input
     * @return array{tahun_akademik_id:int|null, prodi_id:int|null, dosen_id:int|null, cari:string, bagian:string}
     */
    public function normalisasiFilter(array $input, User $pengguna, bool $modeSaya = false): array
    {
        $bagian = $this->normalisasiBagian($input['bagian'] ?? 'pengajaran');

        if (array_key_exists('tahun_akademik_id', $input)) {
            $nilaiTa = $input['tahun_akademik_id'];
            $tahunAkademikId = ($nilaiTa !== null && $nilaiTa !== '' && (int) $nilaiTa > 0)
                ? (int) $nilaiTa
                : null;
        } else {
            $tahunAkademikId = $this->tahunAkademikAktifId();
        }

        $hanyaDosen = $pengguna->isDosen()
            && ! $pengguna->isAdminAkademik()
            && ! $pengguna->isAdminSdm()
            && ! $pengguna->isOperatorProdi();

        if ($modeSaya || $hanyaDosen) {
            return [
                'tahun_akademik_id' => $tahunAkademikId,
                'prodi_id' => null,
                'dosen_id' => $pengguna->dosen?->id ?? 0,
                'cari' => '',
                'bagian' => $bagian,
            ];
        }

        if ($pengguna->isOperatorProdi() && ! $pengguna->isAdminAkademik()) {
            $prodiId = $pengguna->prodi_id ?? 0;
        } else {
            $nilaiProdi = $input['prodi_id'] ?? null;
            $prodiId = ($nilaiProdi !== null && $nilaiProdi !== '' && (int) $nilaiProdi > 0)
                ? (int) $nilaiProdi
                : null;
        }

        $nilaiDosen = $input['dosen_id'] ?? null;
        $dosenId = ($nilaiDosen !== null && $nilaiDosen !== '' && (int) $nilaiDosen > 0)
            ? (int) $nilaiDosen
            : null;

        return [
            'tahun_akademik_id' => $tahunAkademikId,
            'prodi_id' => $prodiId,
            'dosen_id' => $dosenId,
            'cari' => trim((string) ($input['cari'] ?? '')),
            'bagian' => $bagian,
        ];
    }

    /**
     * Kembalikan kunci bagian yang valid; nilai lain jatuh ke pengajaran.
     */
    public function normalisasiBagian(mixed $bagian): string
    {
        $kunci = strtolower(trim((string) ($bagian ?? '')));

        return array_key_exists($kunci, self::BAGIAN) ? $kunci : 'pengajaran';
    }

    /**
     * Judul laporan untuk satu bagian.
     */
    public function judulLaporan(string $bagian, bool $modeSaya = false): string
    {
        $label = self::BAGIAN[$this->normalisasiBagian($bagian)];

        return 'Laporan '.$label.($modeSaya ? ' Saya' : ' Dosen');
    }

    /**
     * Hitung baris kelas dan ringkasan pengajaran untuk satu dosen pada satu tahun akademik.
     *
     * @return array{
     *     dosen:Dosen,
     *     baris:Collection<int, array<string, mixed>>,
     *     ringkasan:array{total_kelas:int, total_sks:int, total_mahasiswa:int, rata_rata_kehadiran:float|null}
     * }
     */
    public function laporanUntukDosen(Dosen $dosen, ?int $tahunAkademikId, string $bagian = 'pengajaran'): array
    {
        $bagian = $this->normalisasiBagian($bagian);

        $hasil = $this->susunLaporan([
            'tahun_akademik_id' => $tahunAkademikId,
            'prodi_id' => null,
            'dosen_id' => $dosen->id,
            'cari' => '',
            'bagian' => $bagian,
        ]);

        $grup = $hasil['dosen']->first();
        $dosen->loadMissing([
            'prodi',
            'pegawai.unitKerja',
            'pegawai.jabatan',
            'pegawai.riwayatJabatan.jabatan',
            'pegawai.riwayatJabatan.unitKerja',
        ]);

        return [
            'dosen' => $dosen,
            'bagian' => $bagian,
            'baris' => $grup['baris'] ?? collect(),
            'ringkasan' => $grup['ringkasan'] ?? $this->ringkasanKosong($bagian),
        ];
    }

    /**
     * Ringkasan bawaan saat dosen belum memiliki data pada bagian terpilih.
     *
     * @return array<string, mixed>
     */
    private function ringkasanKosong(string $bagian): array
    {
        return match ($bagian) {
            'bimbingan' => [
                'total_aktif' => 0,
                'total_selesai' => 0,
                'total_bimbingan' => 0,
                'sesi_disetujui' => 0,
            ],
            'penguji' => [
                'total_sidang' => 0,
                'total_ditugaskan' => 0,
            ],
            'tugas' => [
                'jumlah_struktural_aktif' => 0,
                'jumlah_riwayat' => 0,
                'struktural_aktif' => '-',
            ],
            default => [
                'total_kelas' => 0,
                'total_sks' => 0,
                'total_mahasiswa' => 0,
                'rata_rata_kehadiran' => null,
            ],
        };
    }

    /**
     * Susun data laporan pengajaran yang dikelompokkan per dosen beserta ringkasan keseluruhan.
     *
     * @param  array{tahun_akademik_id:int|null, prodi_id:int|null, dosen_id:int|null, cari:string}  $filter
     * @return array{
     *     dosen:Collection<int, array{
     *         dosen:Dosen,
     *         baris:Collection<int, array<string, mixed>>,
     *         ringkasan:array{total_kelas:int, total_sks:int, total_mahasiswa:int, rata_rata_kehadiran:float|null}
     *     }>,
     *     ringkasan:array{total_dosen:int, total_kelas:int, total_sks:int, total_mahasiswa:int, rata_rata_kehadiran:float|null}
     * }
     */
    public function susunLaporan(array $filter): array
    {
        $bagian = $this->normalisasiBagian($filter['bagian'] ?? 'pengajaran');

        return match ($bagian) {
            'bimbingan' => $this->susunLaporanBimbingan($filter),
            'penguji' => $this->susunLaporanPenguji($filter),
            'tugas' => $this->susunLaporanTugas($filter),
            default => $this->susunLaporanPengajaran($filter),
        };
    }

    /**
     * Susun data pengajaran (18A) yang dikelompokkan per dosen.
     *
     * @param  array<string, mixed>  $filter
     * @return array{dosen:Collection<int, array<string, mixed>>, ringkasan:array<string, mixed>}
     */
    private function susunLaporanPengajaran(array $filter): array
    {
        $daftarKelas = Kelas::query()
            ->with(['dosen.prodi', 'mataKuliah.prodi', 'tahunAkademik'])
            ->withCount([
                'krsItem as jumlah_mahasiswa' => fn (Builder $query) => $query->whereHas(
                    'krs',
                    fn (Builder $krs) => $krs->where('status', 'disetujui'),
                ),
            ])
            ->whereHas('dosen')
            ->when(
                $filter['tahun_akademik_id'] !== null,
                fn (Builder $query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']),
            )
            ->when(
                $filter['prodi_id'] !== null,
                fn (Builder $query) => $query->whereHas(
                    'mataKuliah',
                    fn (Builder $mk) => $mk->where('prodi_id', $filter['prodi_id']),
                ),
            )
            ->when(
                $filter['dosen_id'] !== null,
                fn (Builder $query) => $query->where('dosen_id', $filter['dosen_id']),
            )
            ->when(
                $filter['cari'] !== '',
                fn (Builder $query) => $query->whereHas(
                    'dosen',
                    fn (Builder $dosen) => $dosen->cari($filter['cari'], ['nama', 'nidn']),
                ),
            )
            ->orderBy('dosen_id')
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->orderBy('kode_kelas')
            ->get();

        $kelasIds = $daftarKelas->pluck('id');

        $rekapAbsensi = $kelasIds->isEmpty()
            ? collect()
            : Absensi::query()
                ->whereIn('kelas_id', $kelasIds)
                ->selectRaw(
                    'kelas_id, COUNT(DISTINCT pertemuan) as jumlah_pertemuan, COUNT(*) as total_catatan, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as jumlah_hadir',
                    ['hadir'],
                )
                ->groupBy('kelas_id')
                ->get()
                ->keyBy('kelas_id');

        $urutanHari = [
            'senin' => 1,
            'selasa' => 2,
            'rabu' => 3,
            'kamis' => 4,
            'jumat' => 5,
            'sabtu' => 6,
            'minggu' => 7,
        ];

        $semuaBaris = $daftarKelas->map(function (Kelas $kelas) use ($rekapAbsensi, $urutanHari): array {
            $absensi = $rekapAbsensi->get($kelas->id);
            $jumlahPertemuan = (int) ($absensi->jumlah_pertemuan ?? 0);
            $totalCatatan = (int) ($absensi->total_catatan ?? 0);
            $jumlahHadir = (int) ($absensi->jumlah_hadir ?? 0);
            $persentaseKehadiran = $totalCatatan > 0
                ? round(($jumlahHadir / $totalCatatan) * 100, 2)
                : null;

            $mk = $kelas->mataKuliah;
            $prodi = $mk?->prodi ?? $kelas->dosen?->prodi;

            return [
                'kelas_id' => $kelas->id,
                'dosen_id' => $kelas->dosen_id,
                'kode_kelas' => $kelas->kode_kelas,
                'tahun_akademik' => $kelas->tahunAkademik?->label ?? '-',
                'mata_kuliah_kode' => $mk?->kode ?? '-',
                'mata_kuliah_nama' => $mk?->nama ?? '-',
                'sks' => (int) ($mk?->sks ?? 0),
                'prodi' => $prodi?->nama ?? '-',
                'hari_jam' => $kelas->jadwal,
                'urutan_jadwal' => sprintf('%d-%s-%s', $urutanHari[$kelas->hari] ?? 9, $kelas->jam_mulai, $kelas->kode_kelas),
                'ruang' => $kelas->ruang,
                'kapasitas' => (int) $kelas->kapasitas,
                'jumlah_mahasiswa' => (int) ($kelas->jumlah_mahasiswa ?? 0),
                'jumlah_pertemuan' => $jumlahPertemuan,
                'persentase_kehadiran' => $persentaseKehadiran,
                'status_nilai' => $kelas->label_status_nilai,
                'dosen' => $kelas->dosen,
            ];
        });

        $grupDosen = $semuaBaris
            ->groupBy('dosen_id')
            ->map(function (Collection $barisDosen): array {
                /** @var Dosen $dosen */
                $dosen = $barisDosen->first()['dosen'];
                $barisTerurut = $barisDosen->sortBy('urutan_jadwal')->values();
                $kehadiranTerisi = $barisTerurut
                    ->pluck('persentase_kehadiran')
                    ->filter(fn ($nilai) => $nilai !== null);

                return [
                    'dosen' => $dosen,
                    'baris' => $barisTerurut,
                    'ringkasan' => [
                        'total_kelas' => $barisTerurut->count(),
                        'total_sks' => (int) $barisTerurut->sum('sks'),
                        'total_mahasiswa' => (int) $barisTerurut->sum('jumlah_mahasiswa'),
                        'rata_rata_kehadiran' => $kehadiranTerisi->isNotEmpty()
                            ? round((float) $kehadiranTerisi->avg(), 2)
                            : null,
                    ],
                ];
            })
            ->sortBy(fn (array $grup) => mb_strtolower($grup['dosen']->nama.' '.$grup['dosen']->nidn))
            ->values();

        $semuaKehadiranTerisi = $semuaBaris
            ->pluck('persentase_kehadiran')
            ->filter(fn ($nilai) => $nilai !== null);

        return [
            'dosen' => $grupDosen,
            'ringkasan' => [
                'total_dosen' => $grupDosen->count(),
                'total_kelas' => $semuaBaris->count(),
                'total_sks' => (int) $semuaBaris->sum('sks'),
                'total_mahasiswa' => (int) $semuaBaris->sum('jumlah_mahasiswa'),
                'rata_rata_kehadiran' => $semuaKehadiranTerisi->isNotEmpty()
                    ? round((float) $semuaKehadiranTerisi->avg(), 2)
                    : null,
            ],
        ];
    }

    /**
     * Ambil dosen sesuai filter prodi, dosen, dan pencarian.
     *
     * @param  array<string, mixed>  $filter
     * @return Collection<int, Dosen>
     */
    private function dosenTerfilter(array $filter, bool $denganRelasi = false): Collection
    {
        return Dosen::query()
            ->when($denganRelasi, fn (Builder $query) => $query->with([
                'prodi',
                'pegawai.unitKerja',
                'pegawai.jabatan',
                'pegawai.riwayatJabatan.jabatan',
                'pegawai.riwayatJabatan.unitKerja',
            ]))
            ->when($filter['prodi_id'] !== null, fn (Builder $query) => $query->where('prodi_id', $filter['prodi_id']))
            ->when($filter['dosen_id'] !== null, fn (Builder $query) => $query->where('id', $filter['dosen_id']))
            ->when($filter['cari'] !== '', fn (Builder $query) => $query->cari($filter['cari'], ['nama', 'nidn']))
            ->orderBy('nama')
            ->get();
    }

    /**
     * Susun data bimbingan skripsi per dosen (18B).
     *
     * @param  array<string, mixed>  $filter
     * @return array{dosen:Collection<int, array<string, mixed>>, ringkasan:array<string, int>}
     */
    private function susunLaporanBimbingan(array $filter): array
    {
        $daftarDosen = $this->dosenTerfilter($filter);
        $kosong = ['total_dosen' => 0, 'total_aktif' => 0, 'total_selesai' => 0, 'total_sesi' => 0];

        if ($daftarDosen->isEmpty()) {
            return ['dosen' => collect(), 'ringkasan' => $kosong];
        }

        $dosenIds = $daftarDosen->pluck('id');

        $daftarSkripsi = Skripsi::query()
            ->with(['mahasiswa.prodi', 'tahunAkademik'])
            ->where(function (Builder $query) use ($dosenIds): void {
                $query->whereIn('dosen_pembimbing1_id', $dosenIds)
                    ->orWhereIn('dosen_pembimbing2_id', $dosenIds);
            })
            ->when(
                $filter['tahun_akademik_id'] !== null,
                fn (Builder $query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']),
            )
            ->orderByDesc('id')
            ->get();

        $skripsiIds = $daftarSkripsi->pluck('id');
        $sesiPerDosen = SkripsiBimbingan::query()
            ->whereIn('dosen_id', $dosenIds)
            ->where('status', 'disetujui')
            ->when($skripsiIds->isNotEmpty(), fn (Builder $query) => $query->whereIn('skripsi_id', $skripsiIds))
            ->when($skripsiIds->isEmpty(), fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->selectRaw('dosen_id, skripsi_id, COUNT(*) as jumlah')
            ->groupBy('dosen_id', 'skripsi_id')
            ->get();

        $sesiLookup = [];
        $sesiDosen = [];
        foreach ($sesiPerDosen as $item) {
            $sesiLookup[$item->dosen_id.':'.$item->skripsi_id] = (int) $item->jumlah;
            $sesiDosen[$item->dosen_id] = ($sesiDosen[$item->dosen_id] ?? 0) + (int) $item->jumlah;
        }

        $barisPerDosen = [];
        foreach ($daftarSkripsi as $skripsi) {
            $mahasiswa = $skripsi->mahasiswa;
            $aktif = ! in_array($skripsi->status, ['selesai', 'ditolak'], true);

            foreach ([1 => 'dosen_pembimbing1_id', 2 => 'dosen_pembimbing2_id'] as $ke => $kolom) {
                $dosenId = $skripsi->{$kolom};
                if ($dosenId === null || ! $dosenIds->contains($dosenId)) {
                    continue;
                }

                $barisPerDosen[$dosenId][] = [
                    'skripsi_id' => $skripsi->id,
                    'mahasiswa_id' => $mahasiswa?->id,
                    'nama' => $mahasiswa?->nama ?? '-',
                    'nim' => $mahasiswa?->nim ?? '-',
                    'prodi' => $mahasiswa?->prodi?->nama ?? '-',
                    'judul' => $skripsi->judul,
                    'peran' => 'Pembimbing '.$ke,
                    'peran_ke' => $ke,
                    'status' => $skripsi->status,
                    'status_label' => $skripsi->label_status,
                    'aktif' => $aktif,
                    'sesi_disetujui' => $sesiLookup[$dosenId.':'.$skripsi->id] ?? 0,
                    'tahun_akademik' => $skripsi->tahunAkademik?->label ?? '-',
                ];
            }
        }

        $grupDosen = $daftarDosen->map(function (Dosen $dosen) use ($barisPerDosen, $sesiDosen): ?array {
            if (empty($barisPerDosen[$dosen->id])) {
                return null;
            }

            $baris = collect($barisPerDosen[$dosen->id])->sortBy('nama')->values();

            return [
                'dosen' => $dosen,
                'baris' => $baris,
                'ringkasan' => [
                    'total_aktif' => $baris->where('aktif', true)->count(),
                    'total_selesai' => $baris->where('status', 'selesai')->count(),
                    'total_bimbingan' => $baris->count(),
                    'sesi_disetujui' => (int) ($sesiDosen[$dosen->id] ?? 0),
                ],
            ];
        })->filter()->values();

        return [
            'dosen' => $grupDosen,
            'ringkasan' => [
                'total_dosen' => $grupDosen->count(),
                'total_aktif' => (int) $grupDosen->sum(fn (array $grup) => $grup['ringkasan']['total_aktif']),
                'total_selesai' => (int) $grupDosen->sum(fn (array $grup) => $grup['ringkasan']['total_selesai']),
                'total_sesi' => (int) $grupDosen->sum(fn (array $grup) => $grup['ringkasan']['sesi_disetujui']),
            ],
        ];
    }

    /**
     * Susun data penguji sidang skripsi per dosen (18B).
     *
     * @param  array<string, mixed>  $filter
     * @return array{dosen:Collection<int, array<string, mixed>>, ringkasan:array<string, int>}
     */
    private function susunLaporanPenguji(array $filter): array
    {
        $daftarDosen = $this->dosenTerfilter($filter);
        $kosong = ['total_dosen' => 0, 'total_sidang' => 0, 'total_ditugaskan' => 0];

        if ($daftarDosen->isEmpty()) {
            return ['dosen' => collect(), 'ringkasan' => $kosong];
        }

        $dosenIds = $daftarDosen->pluck('id');

        $daftarSkripsi = Skripsi::query()
            ->with(['mahasiswa.prodi', 'tahunAkademik'])
            ->where(function (Builder $query) use ($dosenIds): void {
                $query->whereIn('dosen_penguji1_id', $dosenIds)
                    ->orWhereIn('dosen_penguji2_id', $dosenIds)
                    ->orWhereIn('dosen_penguji3_id', $dosenIds);
            })
            ->when(
                $filter['tahun_akademik_id'] !== null,
                fn (Builder $query) => $query->where('tahun_akademik_id', $filter['tahun_akademik_id']),
            )
            ->orderByDesc('id')
            ->get();

        $barisPerDosen = [];
        foreach ($daftarSkripsi as $skripsi) {
            $mahasiswa = $skripsi->mahasiswa;
            $sudahSidang = $skripsi->tanggal_sidang !== null;

            foreach ([1 => 'dosen_penguji1_id', 2 => 'dosen_penguji2_id', 3 => 'dosen_penguji3_id'] as $ke => $kolom) {
                $dosenId = $skripsi->{$kolom};
                if ($dosenId === null || ! $dosenIds->contains($dosenId)) {
                    continue;
                }

                $barisPerDosen[$dosenId][] = [
                    'skripsi_id' => $skripsi->id,
                    'mahasiswa_id' => $mahasiswa?->id,
                    'nama' => $mahasiswa?->nama ?? '-',
                    'nim' => $mahasiswa?->nim ?? '-',
                    'prodi' => $mahasiswa?->prodi?->nama ?? '-',
                    'judul' => $skripsi->judul,
                    'peran' => 'Penguji '.$ke,
                    'peran_ke' => $ke,
                    'tanggal_sidang' => $skripsi->tanggal_sidang?->format('d/m/Y'),
                    'tanggal_sidang_teks' => $skripsi->tanggal_sidang?->locale('id')->translatedFormat('d F Y') ?? '-',
                    'sudah_sidang' => $sudahSidang,
                    'nilai_akhir' => $skripsi->nilai_akhir !== null ? (float) $skripsi->nilai_akhir : null,
                    'nilai_huruf' => $skripsi->nilai_huruf ?? '-',
                    'status' => $skripsi->status,
                    'status_label' => $skripsi->label_status,
                    'tahun_akademik' => $skripsi->tahunAkademik?->label ?? '-',
                ];
            }
        }

        $grupDosen = $daftarDosen->map(function (Dosen $dosen) use ($barisPerDosen): ?array {
            if (empty($barisPerDosen[$dosen->id])) {
                return null;
            }

            $baris = collect($barisPerDosen[$dosen->id])->sortBy('nama')->values();

            return [
                'dosen' => $dosen,
                'baris' => $baris,
                'ringkasan' => [
                    'total_sidang' => $baris->where('sudah_sidang', true)->count(),
                    'total_ditugaskan' => $baris->count(),
                ],
            ];
        })->filter()->values();

        return [
            'dosen' => $grupDosen,
            'ringkasan' => [
                'total_dosen' => $grupDosen->count(),
                'total_sidang' => (int) $grupDosen->sum(fn (array $grup) => $grup['ringkasan']['total_sidang']),
                'total_ditugaskan' => (int) $grupDosen->sum(fn (array $grup) => $grup['ringkasan']['total_ditugaskan']),
            ],
        ];
    }

    /**
     * Susun data tugas tambahan (jabatan struktural dan riwayat) per dosen (18B).
     *
     * @param  array<string, mixed>  $filter
     * @return array{dosen:Collection<int, array<string, mixed>>, ringkasan:array<string, int>}
     */
    private function susunLaporanTugas(array $filter): array
    {
        $daftarDosen = $this->dosenTerfilter($filter, true);
        $grupDosen = $daftarDosen->map(function (Dosen $dosen): array {
            $pegawai = $dosen->pegawai;
            $riwayat = $pegawai !== null
                ? $pegawai->riwayatJabatan
                    ->sortByDesc(fn (RiwayatJabatan $item) => $item->tanggal_mulai?->timestamp ?? 0)
                    ->values()
                : collect();

            $baris = $riwayat->map(function (RiwayatJabatan $item): array {
                $aktif = $item->tanggal_selesai === null
                    || $item->tanggal_selesai->toDateString() >= today()->toDateString();

                return [
                    'jabatan' => $item->jabatan?->nama ?? '-',
                    'unit_kerja' => $item->unitKerja?->nama ?? '-',
                    'tanggal_mulai' => $item->tanggal_mulai?->format('d/m/Y') ?? '-',
                    'tanggal_selesai' => $item->tanggal_selesai?->format('d/m/Y') ?? '-',
                    'aktif' => $aktif,
                    'status_label' => $aktif ? 'Aktif' : 'Selesai',
                ];
            });

            $aktif = $baris->where('aktif', true)->pluck('jabatan')->unique()->values();

            return [
                'dosen' => $dosen,
                'baris' => $baris,
                'unit_kerja' => $pegawai?->unitKerja?->nama ?? '-',
                'jabatan_pegawai' => $pegawai?->jabatan?->nama ?? '-',
                'ringkasan' => [
                    'jumlah_struktural_aktif' => $aktif->count(),
                    'jumlah_riwayat' => $baris->count(),
                    'struktural_aktif' => $aktif->isNotEmpty() ? $aktif->implode(', ') : '-',
                ],
            ];
        })->values();

        return [
            'dosen' => $grupDosen,
            'ringkasan' => [
                'total_dosen' => $grupDosen->count(),
                'total_struktural_aktif' => (int) $grupDosen->sum(fn (array $grup) => $grup['ringkasan']['jumlah_struktural_aktif']),
                'total_riwayat' => (int) $grupDosen->sum(fn (array $grup) => $grup['ringkasan']['jumlah_riwayat']),
            ],
        ];
    }

    /**
     * Ekspor laporan pengajaran ke berkas Excel (.xlsx).
     *
     * @param  array{tahun_akademik_id:int|null, prodi_id:int|null, dosen_id:int|null, cari:string}  $filter
     */
    public function eksporXlsx(array $filter, bool $modeSaya = false): BinaryFileResponse
    {
        $bagian = $this->normalisasiBagian($filter['bagian'] ?? 'pengajaran');
        if ($bagian !== 'pengajaran') {
            return $this->eksporXlsxBagian($filter, $modeSaya, $bagian);
        }

        $laporan = $this->susunLaporan($filter);
        $namaBerkas = $this->namaBerkas('xlsx', $modeSaya, $filter);

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx-pengajar-');
        $writer = new XlsxWriter(new XlsxWriterOptions);
        $writer->openToFile($tmp);

        $sheet = $writer->getCurrentSheet();
        $sheet->setName($modeSaya ? 'Pengajaran Saya' : 'Laporan Pengajaran');

        $lebarKolom = [
            1 => 16,
            2 => 28,
            3 => 24,
            4 => 18,
            5 => 12,
            6 => 24,
            7 => 12,
            8 => 12,
            9 => 32,
            10 => 8,
            11 => 24,
            12 => 22,
            13 => 16,
            14 => 12,
            15 => 16,
            16 => 16,
            17 => 14,
            18 => 20,
        ];

        foreach ($lebarKolom as $kolom => $lebar) {
            $sheet->setColumnWidth((float) $lebar, $kolom);
        }

        $headerStyle = (new Style)
            ->setFontBold()
            ->setFontColor(Color::rgb(31, 42, 34))
            ->setBackgroundColor(Color::toARGB('E2ECE3'))
            ->setCellAlignment(CellAlignment::CENTER);

        $boldStyle = (new Style)->setFontBold();
        $formatAngka = [
            9 => '#,##0',
            13 => '#,##0',
            14 => '#,##0',
            15 => '#,##0',
            16 => '#,##0.00',
        ];
        $styleCache = [];

        $writer->addRow(new Row(array_map(
            fn (string $teks) => new StringCell($teks, $headerStyle),
            self::HEADER_EKSPOR,
        )));

        $tulisBaris = function (array $nilaiBaris, bool $tebal = false) use ($writer, $formatAngka, $boldStyle, &$styleCache): void {
            $cells = [];

            foreach (array_values($nilaiBaris) as $indeks => $nilai) {
                if (is_int($nilai) || is_float($nilai)) {
                    $style = null;
                    if (isset($formatAngka[$indeks])) {
                        $kunci = $formatAngka[$indeks].($tebal ? '_b' : '');
                        $styleCache[$kunci] ??= (new Style)
                            ->setFormat($formatAngka[$indeks])
                            ->setFontBold($tebal);
                        $style = $styleCache[$kunci];
                    } elseif ($tebal) {
                        $style = $boldStyle;
                    }
                    $cells[] = new NumericCell($nilai, $style);
                } else {
                    $cells[] = new StringCell((string) ($nilai ?? ''), $tebal ? $boldStyle : null);
                }
            }

            $writer->addRow(new Row($cells));
        };

        foreach ($laporan['dosen'] as $grup) {
            $dosen = $grup['dosen'];
            foreach ($grup['baris'] as $baris) {
                $tulisBaris($this->barisEkspor($dosen, $baris));
            }
        }

        if ($laporan['ringkasan']['total_kelas'] > 0) {
            $tulisBaris([
                'TOTAL',
                $laporan['ringkasan']['total_dosen'].' dosen',
                '',
                '',
                '',
                '',
                $laporan['ringkasan']['total_kelas'].' kelas',
                '',
                '',
                $laporan['ringkasan']['total_sks'],
                '',
                '',
                '',
                '',
                $laporan['ringkasan']['total_mahasiswa'],
                '',
                $laporan['ringkasan']['rata_rata_kehadiran'] ?? '-',
                '',
            ], true);
        }

        $writer->close();

        return response()->download($tmp, $namaBerkas, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Ekspor laporan pengajaran ke berkas CSV (UTF-8 BOM, pemisah titik koma).
     *
     * @param  array{tahun_akademik_id:int|null, prodi_id:int|null, dosen_id:int|null, cari:string}  $filter
     */
    public function eksporCsv(array $filter, bool $modeSaya = false): BinaryFileResponse
    {
        $bagian = $this->normalisasiBagian($filter['bagian'] ?? 'pengajaran');
        if ($bagian !== 'pengajaran') {
            return $this->eksporCsvBagian($filter, $modeSaya, $bagian);
        }

        $laporan = $this->susunLaporan($filter);
        $namaBerkas = $this->namaBerkas('csv', $modeSaya, $filter);

        $tmp = tempnam(sys_get_temp_dir(), 'csv-pengajar-');
        $options = new CsvWriterOptions;
        $options->FIELD_DELIMITER = ';';
        $options->SHOULD_ADD_BOM = true;

        $writer = new CsvWriter($options);
        $writer->openToFile($tmp);
        $writer->addRow(Row::fromValues(self::HEADER_EKSPOR));

        foreach ($laporan['dosen'] as $grup) {
            $dosen = $grup['dosen'];
            foreach ($grup['baris'] as $baris) {
                $cells = array_map(
                    fn ($nilai) => new StringCell($this->amanUntukCsv($nilai), null),
                    $this->barisEkspor($dosen, $baris),
                );
                $writer->addRow(new Row($cells));
            }
        }

        $writer->close();

        return response()->download($tmp, $namaBerkas, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Susun keterangan filter untuk tampilan dan header PDF.
     *
     * @param  array{tahun_akademik_id:int|null, prodi_id:int|null, dosen_id:int|null, cari:string}  $filter
     */
    public function teksFilter(array $filter, bool $modeSaya = false): string
    {
        $bagian = [];
        $bagianLaporan = $this->normalisasiBagian($filter['bagian'] ?? 'pengajaran');
        if ($bagianLaporan !== 'pengajaran') {
            $bagian[] = 'Bagian: '.self::BAGIAN[$bagianLaporan];
        }

        if ($filter['tahun_akademik_id'] !== null) {
            $bagian[] = 'Tahun Akademik: '.(TahunAkademik::find($filter['tahun_akademik_id'])?->label ?? '-');
        } else {
            $bagian[] = 'Semua Tahun Akademik';
        }

        if (! $modeSaya) {
            if ($filter['prodi_id'] !== null) {
                $bagian[] = 'Prodi: '.(Prodi::find($filter['prodi_id'])?->nama ?? '-');
            }

            if ($filter['dosen_id'] !== null) {
                $dosen = Dosen::query()
                    ->when($filter['prodi_id'] !== null, fn (Builder $query) => $query->where('prodi_id', $filter['prodi_id']))
                    ->find($filter['dosen_id']);
                if ($dosen !== null) {
                    $bagian[] = 'Dosen: '.$dosen->nama.' ('.$dosen->nidn.')';
                }
            }

            if ($filter['cari'] !== '') {
                $bagian[] = 'Cari: '.$filter['cari'];
            }
        }

        return implode(' · ', $bagian);
    }

    /**
     * Bentuk nama berkas unduhan yang deskriptif.
     *
     * @param  array{tahun_akademik_id:int|null, prodi_id:int|null, dosen_id:int|null, cari:string}|null  $filter
     */
    public function namaBerkas(string $ekstensi, bool $modeSaya = false, ?array $filter = null): string
    {
        $bagian = $this->normalisasiBagian($filter['bagian'] ?? 'pengajaran');
        $awalan = self::PREFIX_BERKAS[$bagian].($modeSaya ? '-saya' : '-dosen');
        $bagianTa = '';

        if ($filter !== null && $filter['tahun_akademik_id'] !== null) {
            $ta = TahunAkademik::find($filter['tahun_akademik_id']);
            if ($ta !== null) {
                $bagianTa = '-'.Str::slug($ta->tahun.'-'.$ta->semester);
            }
        }

        return $awalan.$bagianTa.'-'.now()->format('Y-m-d').'.'.$ekstensi;
    }

    /**
     * Ekspor XLSX untuk bagian bimbingan, penguji, dan tugas tambahan.
     *
     * @param  array<string, mixed>  $filter
     */
    private function eksporXlsxBagian(array $filter, bool $modeSaya, string $bagian): BinaryFileResponse
    {
        [$header, $baris, $lebar] = $this->dataEksporBagian($filter, $bagian);
        $label = self::BAGIAN[$bagian].($modeSaya ? ' Saya' : '');

        return app(ExcelService::class)->ekspor(
            $this->namaBerkas('xlsx', $modeSaya, $filter),
            'Laporan '.$label,
            $header,
            $baris,
            $lebar,
        );
    }

    /**
     * Ekspor CSV untuk bagian bimbingan, penguji, dan tugas tambahan.
     *
     * @param  array<string, mixed>  $filter
     */
    private function eksporCsvBagian(array $filter, bool $modeSaya, string $bagian): BinaryFileResponse
    {
        [$header, $baris] = $this->dataEksporBagian($filter, $bagian);
        $namaBerkas = $this->namaBerkas('csv', $modeSaya, $filter);

        $tmp = tempnam(sys_get_temp_dir(), 'csv-pengajar-');
        $options = new CsvWriterOptions;
        $options->FIELD_DELIMITER = ';';
        $options->SHOULD_ADD_BOM = true;

        $writer = new CsvWriter($options);
        $writer->openToFile($tmp);
        $writer->addRow(Row::fromValues($header));

        foreach ($baris as $item) {
            $cells = array_map(fn ($nilai) => new StringCell($this->amanUntukCsv($nilai), null), $item);
            $writer->addRow(new Row($cells));
        }

        $writer->close();

        return response()->download($tmp, $namaBerkas, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Susun header, baris, dan lebar kolom ekspor untuk bagian non-pengajaran.
     *
     * @param  array<string, mixed>  $filter
     * @return array{0:array<int, string>, 1:array<int, array<int, mixed>>, 2:array<int, float>}
     */
    private function dataEksporBagian(array $filter, string $bagian): array
    {
        $laporan = $this->susunLaporan($filter);

        if ($bagian === 'bimbingan') {
            $header = ['NIDN', 'Nama Dosen', 'Prodi Dosen', 'NIM', 'Nama Mahasiswa', 'Judul Skripsi', 'Peran Pembimbing', 'Status Skripsi', 'Sesi Disetujui', 'Tahun Akademik'];
            $baris = [];

            foreach ($laporan['dosen'] as $grup) {
                $dosen = $grup['dosen'];
                foreach ($grup['baris'] as $item) {
                    $baris[] = [
                        $dosen->nidn,
                        $dosen->nama,
                        $dosen->prodi?->nama ?? '-',
                        $item['nim'],
                        $item['nama'],
                        $item['judul'],
                        $item['peran'],
                        $item['status_label'],
                        $item['sesi_disetujui'],
                        $item['tahun_akademik'],
                    ];
                }
            }

            $baris[] = [
                'TOTAL',
                $laporan['ringkasan']['total_dosen'].' dosen',
                '', '', '', '', '',
                $laporan['ringkasan']['total_aktif'].' aktif / '.$laporan['ringkasan']['total_selesai'].' selesai',
                $laporan['ringkasan']['total_sesi'],
                '',
            ];

            return [$header, $baris, [1 => 16, 2 => 28, 3 => 24, 4 => 16, 5 => 28, 6 => 48, 7 => 18, 8 => 18, 9 => 16, 10 => 22]];
        }

        if ($bagian === 'penguji') {
            $header = ['NIDN', 'Nama Dosen', 'Prodi Dosen', 'NIM', 'Nama Mahasiswa', 'Judul Skripsi', 'Peran Penguji', 'Tanggal Sidang', 'Nilai Akhir', 'Nilai Huruf', 'Status Skripsi', 'Tahun Akademik'];
            $baris = [];

            foreach ($laporan['dosen'] as $grup) {
                $dosen = $grup['dosen'];
                foreach ($grup['baris'] as $item) {
                    $baris[] = [
                        $dosen->nidn,
                        $dosen->nama,
                        $dosen->prodi?->nama ?? '-',
                        $item['nim'],
                        $item['nama'],
                        $item['judul'],
                        $item['peran'],
                        $item['tanggal_sidang'] ?? '-',
                        $item['nilai_akhir'] ?? '-',
                        $item['nilai_huruf'],
                        $item['status_label'],
                        $item['tahun_akademik'],
                    ];
                }
            }

            $baris[] = [
                'TOTAL',
                $laporan['ringkasan']['total_dosen'].' dosen',
                '', '', '', '', '',
                $laporan['ringkasan']['total_sidang'].' sidang',
                '', '', '', '',
            ];

            return [$header, $baris, [1 => 16, 2 => 28, 3 => 24, 4 => 16, 5 => 28, 6 => 48, 7 => 16, 8 => 16, 9 => 12, 10 => 12, 11 => 18, 12 => 22]];
        }

        $header = ['NIDN', 'Nama Dosen', 'Prodi Dosen', 'Jabatan Akademik', 'Unit Kerja', 'Jabatan Struktural Aktif', 'Riwayat Jabatan', 'Unit Kerja Riwayat', 'Tanggal Mulai', 'Tanggal Selesai', 'Status'];
        $baris = [];

        foreach ($laporan['dosen'] as $grup) {
            $dosen = $grup['dosen'];
            $ringkas = $grup['ringkasan'];

            if ($grup['baris']->isEmpty()) {
                $baris[] = [
                    $dosen->nidn,
                    $dosen->nama,
                    $dosen->prodi?->nama ?? '-',
                    $dosen->jabatan_akademik ?? '-',
                    $grup['unit_kerja'] ?? '-',
                    $ringkas['struktural_aktif'],
                    '-',
                    '-',
                    '-',
                    '-',
                    '-',
                ];

                continue;
            }

            foreach ($grup['baris'] as $item) {
                $baris[] = [
                    $dosen->nidn,
                    $dosen->nama,
                    $dosen->prodi?->nama ?? '-',
                    $dosen->jabatan_akademik ?? '-',
                    $grup['unit_kerja'] ?? '-',
                    $ringkas['struktural_aktif'],
                    $item['jabatan'],
                    $item['unit_kerja'],
                    $item['tanggal_mulai'],
                    $item['tanggal_selesai'],
                    $item['status_label'],
                ];
            }
        }

        $baris[] = [
            'TOTAL',
            $laporan['ringkasan']['total_dosen'].' dosen',
            '', '', '',
            $laporan['ringkasan']['total_struktural_aktif'].' aktif',
            $laporan['ringkasan']['total_riwayat'].' riwayat',
            '', '', '', '',
        ];

        return [$header, $baris, [1 => 16, 2 => 28, 3 => 24, 4 => 18, 5 => 24, 6 => 28, 7 => 28, 8 => 24, 9 => 14, 10 => 14, 11 => 12]];
    }

    /**
     * @param  array<string, mixed>  $baris
     * @return array<int, string|int|float>
     */
    private function barisEkspor(Dosen $dosen, array $baris): array
    {
        return [
            $dosen->nidn,
            $dosen->nama,
            $dosen->prodi?->nama ?? '-',
            $dosen->jabatan_akademik ?? '-',
            $dosen->pendidikan_terakhir ?? '-',
            $baris['tahun_akademik'],
            $baris['kode_kelas'],
            $baris['mata_kuliah_kode'],
            $baris['mata_kuliah_nama'],
            $baris['sks'],
            $baris['prodi'],
            $baris['hari_jam'],
            $baris['ruang'] ?? '-',
            $baris['kapasitas'],
            $baris['jumlah_mahasiswa'],
            $baris['jumlah_pertemuan'],
            $baris['persentase_kehadiran'] !== null ? $baris['persentase_kehadiran'] : '',
            $baris['status_nilai'],
        ];
    }

    private function amanUntukCsv(mixed $nilai): string
    {
        $teks = (string) ($nilai ?? '');

        if ($teks !== '' && in_array($teks[0], ['=', '+', '-', '@'], true)) {
            return "'".$teks;
        }

        return $teks;
    }
}
