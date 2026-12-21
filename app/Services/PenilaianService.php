<?php

namespace App\Services;

use App\Models\BatasNilai;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Mahasiswa;
use App\Models\MbkmKonversi;
use App\Models\Nilai;
use App\Models\RplMataKuliah;
use App\Models\TahunAkademik;
use Illuminate\Support\Collection;

class PenilaianService
{
    /** @var Collection<int, BatasNilai>|null */
    private ?Collection $batasNilai = null;

    public function __construct(
        private readonly KalenderProsesService $kalender,
    ) {}

    /**
     * Nilai dianggap sah bila kelas sudah disahkan, atau tanggal pengesahan nilai sudah lewat.
     */
    public function kelasSah(Kelas $kelas): bool
    {
        if ($kelas->status_nilai === 'disahkan') {
            return true;
        }

        return $kelas->tahunAkademik !== null
            && $this->kalender->nilaiTerkunciOtomatis($kelas->tahunAkademik);
    }

    /**
     * @return Collection<int, BatasNilai>
     */
    public function batasNilai(): Collection
    {
        return $this->batasNilai ??= BatasNilai::orderByDesc('batas_bawah')->get();
    }

    public function hurufMutu(?float $nilaiAkhir): ?BatasNilai
    {
        if ($nilaiAkhir === null) {
            return null;
        }

        return $this->batasNilai()->first(
            fn (BatasNilai $batas) => $nilaiAkhir >= $batas->batas_bawah,
        );
    }

    public function nilaiAkhir(Kelas $kelas, Mahasiswa $mahasiswa): ?float
    {
        $komponen = $kelas->komponenNilai;

        if ($komponen->isEmpty()) {
            return null;
        }

        $nilai = Nilai::query()
            ->whereIn('komponen_nilai_id', $komponen->pluck('id'))
            ->where('mahasiswa_id', $mahasiswa->id)
            ->pluck('nilai', 'komponen_nilai_id');

        if ($nilai->isEmpty()) {
            return null;
        }

        $total = 0.0;
        $bobot = 0.0;

        foreach ($komponen as $item) {
            $bobot += $item->bobot;
            $total += ((float) ($nilai[$item->id] ?? 0)) * $item->bobot;
        }

        if ($bobot <= 0) {
            return null;
        }

        return round($total / 100, 2);
    }

    public function sudahLulus(Mahasiswa $mahasiswa, int $mataKuliahId): bool
    {
        $daftarItem = KrsItem::query()
            ->whereHas('krs', fn ($query) => $query
                ->where('mahasiswa_id', $mahasiswa->id)
                ->where('status', 'disetujui'))
            ->whereHas('kelas', fn ($query) => $query->where('mata_kuliah_id', $mataKuliahId))
            ->with(['kelas.komponenNilai'])
            ->get();

        foreach ($daftarItem as $item) {
            if (! $this->kelasSah($item->kelas)) {
                continue;
            }

            $batas = $this->hurufMutu($this->nilaiAkhir($item->kelas, $mahasiswa));

            if ($batas?->lulus()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Rekap nilai mahasiswa per semester yang sudah disetujui.
     *
     * @return array<int, array<string, mixed>>
     */
    public function rekap(Mahasiswa $mahasiswa): array
    {
        $daftarKrs = $mahasiswa->krs()
            ->where('status', 'disetujui')
            ->with([
                'tahunAkademik',
                'items.kelas.mataKuliah',
                'items.kelas.komponenNilai',
            ])
            ->get()
            ->filter(fn ($krs) => $krs->tahunAkademik !== null)
            ->sortBy(fn ($krs) => $krs->tahunAkademik->tahun.'-'.$krs->tahunAkademik->semester)
            ->values();

        $perTahun = [];

        foreach ($daftarKrs as $krs) {
            $kunci = $krs->tahunAkademik->id;
            $perTahun[$kunci] ??= [
                'tahun_akademik' => $krs->tahunAkademik,
                'items' => [],
            ];

            foreach ($krs->items as $item) {
                $kelas = $item->kelas;
                $mataKuliah = $kelas?->mataKuliah;

                if (! $kelas || ! $mataKuliah) {
                    continue;
                }

                $sah = $this->kelasSah($kelas);
                $nilaiAkhir = $this->nilaiAkhir($kelas, $mahasiswa);
                $batas = $sah ? $this->hurufMutu($nilaiAkhir) : null;

                $perTahun[$kunci]['items'][] = [
                    'mata_kuliah' => $mataKuliah,
                    'kelas' => $kelas,
                    'sks' => $item->sks,
                    'nilai_akhir' => $sah ? $nilaiAkhir : null,
                    'huruf' => $batas?->huruf,
                    'bobot_ipk' => $batas?->bobot_ipk,
                    'lulus' => $sah && ($batas?->lulus() ?? false),
                    'disahkan' => $sah,
                    'status_nilai' => $kelas->status_nilai,
                    'sumber' => 'krs',
                    'label_sumber' => null,
                ];
            }
        }

        // Jalur bersama KHS/transkrip: nilai hasil konversi MBKM dan RPL yang
        // sudah disahkan ikut masuk rekap tanpa membuat kelas atau nilai palsu.
        foreach ($this->pengakuan($mahasiswa) as $kunci => $kelompok) {
            $perTahun[$kunci] ??= [
                'tahun_akademik' => $kelompok['tahun_akademik'],
                'items' => [],
            ];

            foreach ($kelompok['items'] as $baris) {
                $perTahun[$kunci]['items'][] = $baris;
            }
        }

        uasort($perTahun, fn (array $a, array $b) => ($a['tahun_akademik']->tahun.'-'.$a['tahun_akademik']->semester)
            <=> ($b['tahun_akademik']->tahun.'-'.$b['tahun_akademik']->semester));

        $hasil = [];

        foreach ($perTahun as $kelompok) {
            $totalMutu = 0.0;
            $totalSks = 0;
            $totalSksLulus = 0;

            foreach ($kelompok['items'] as $baris) {
                if ($baris['huruf'] === null || $baris['bobot_ipk'] === null) {
                    continue;
                }

                $totalSks += $baris['sks'];
                $totalMutu += $baris['bobot_ipk'] * $baris['sks'];

                if ($baris['lulus']) {
                    $totalSksLulus += $baris['sks'];
                }
            }

            $hasil[] = [
                'tahun_akademik' => $kelompok['tahun_akademik'],
                'items' => $kelompok['items'],
                'sks' => $totalSks,
                'sks_lulus' => $totalSksLulus,
                'ips' => $totalSks > 0 ? round($totalMutu / $totalSks, 2) : null,
            ];
        }

        return $hasil;
    }

    /**
     * Baris nilai pengakuan (MBKM disetujui dan RPL disetujui) dikelompokkan
     * per tahun akademik. Dipakai rekap() agar KHS, transkrip, IPK, dan SKS
     * lulus memakai satu jalur yang sama.
     *
     * @return array<int, array{tahun_akademik:TahunAkademik, items:array<int, array<string, mixed>>}>
     */
    public function pengakuan(Mahasiswa $mahasiswa): array
    {
        $kelompok = [];

        $konversi = MbkmKonversi::query()
            ->where('status', 'disetujui')
            ->whereNotNull('nilai_huruf')
            ->whereHas('pendaftar', fn ($query) => $query->where('mahasiswa_id', $mahasiswa->id))
            ->with(['mataKuliah', 'pendaftar.program.tahunAkademik'])
            ->get();

        foreach ($konversi as $item) {
            $tahun = $item->pendaftar?->program?->tahunAkademik;
            $mataKuliah = $item->mataKuliah;

            if ($tahun === null || $mataKuliah === null) {
                continue;
            }

            $this->tambahBarisPengakuan($kelompok, $tahun, [
                'mata_kuliah' => $mataKuliah,
                'sks' => (int) $item->sks,
                'nilai_akhir' => $item->nilai_angka !== null ? (float) $item->nilai_angka : null,
                'huruf' => $item->nilai_huruf,
                'sumber' => 'mbkm',
                'label_sumber' => 'MBKM',
            ]);
        }

        $tahunRpl = TahunAkademik::aktif()->first()
            ?? TahunAkademik::orderByDesc('tahun')->orderByDesc('semester')->first();

        if ($tahunRpl !== null) {
            $rpl = RplMataKuliah::query()
                ->where('rekomendasi', 'lulus')
                ->whereNotNull('nilai_huruf')
                ->whereHas('pengajuan', fn ($query) => $query
                    ->where('mahasiswa_id', $mahasiswa->id)
                    ->where('status', 'disetujui'))
                ->with('mataKuliah')
                ->get();

            foreach ($rpl as $item) {
                if ($item->mataKuliah === null) {
                    continue;
                }

                $this->tambahBarisPengakuan($kelompok, $tahunRpl, [
                    'mata_kuliah' => $item->mataKuliah,
                    'sks' => (int) $item->sks,
                    'nilai_akhir' => $item->nilai_angka !== null ? (float) $item->nilai_angka : null,
                    'huruf' => $item->nilai_huruf,
                    'sumber' => 'rpl',
                    'label_sumber' => 'RPL',
                ]);
            }
        }

        return $kelompok;
    }

    /**
     * @param  array<int, array{tahun_akademik:TahunAkademik, items:array<int, array<string, mixed>>}>  $kelompok
     * @param  array<string, mixed>  $baris
     */
    private function tambahBarisPengakuan(array &$kelompok, TahunAkademik $tahun, array $baris): void
    {
        $batas = $this->batasNilai()->firstWhere('huruf', $baris['huruf']);

        $kelompok[$tahun->id] ??= [
            'tahun_akademik' => $tahun,
            'items' => [],
        ];

        $kelompok[$tahun->id]['items'][] = [
            'mata_kuliah' => $baris['mata_kuliah'],
            'kelas' => null,
            'sks' => $baris['sks'],
            'nilai_akhir' => $baris['nilai_akhir'],
            'huruf' => $baris['huruf'],
            'bobot_ipk' => $batas?->bobot_ipk,
            'lulus' => $batas?->lulus() ?? false,
            'disahkan' => true,
            'status_nilai' => 'disahkan',
            'sumber' => $baris['sumber'],
            'label_sumber' => $baris['label_sumber'],
        ];
    }

    public function ipk(Mahasiswa $mahasiswa): ?float
    {
        $totalMutu = 0.0;
        $totalSks = 0;

        foreach ($this->rekap($mahasiswa) as $semester) {
            foreach ($semester['items'] as $baris) {
                if ($baris['huruf'] === null) {
                    continue;
                }

                $totalSks += $baris['sks'];
                $totalMutu += $baris['bobot_ipk'] * $baris['sks'];
            }
        }

        return $totalSks > 0 ? round($totalMutu / $totalSks, 2) : null;
    }

    public function sksLulus(Mahasiswa $mahasiswa): int
    {
        return (int) collect($this->rekap($mahasiswa))
            ->sum(fn (array $semester) => collect($semester['items'])
                ->filter(fn (array $item) => $item['lulus'])
                ->sum('sks'));
    }

    public function predikat(?float $ipk): ?string
    {
        if ($ipk === null) {
            return null;
        }

        foreach (config('siakad.predikat') as $aturan) {
            if ($ipk >= $aturan['min_ipk']) {
                return $aturan['label'];
            }
        }

        return null;
    }

    /**
     * Nilai akhir dan huruf mutu untuk item KRS tertentu.
     *
     * @return array<int, array{nilai_akhir: float|null, huruf: string|null}>
     */
    public function hasilKelasMahasiswa(Krs $krs): array
    {
        $hasil = [];

        foreach ($krs->items as $item) {
            if (! $item->kelas) {
                continue;
            }

            $nilaiAkhir = $this->nilaiAkhir($item->kelas, $krs->mahasiswa);
            $hasil[$item->kelas_id] = [
                'nilai_akhir' => $nilaiAkhir,
                'huruf' => $this->hurufMutu($nilaiAkhir)?->huruf,
            ];
        }

        return $hasil;
    }

    /**
     * Nilai akhir dan huruf mutu seluruh mahasiswa terdaftar pada satu kelas.
     *
     * @return array<int, array{nilai_akhir: float|null, huruf: string|null}>
     */
    public function hasilKelas(Kelas $kelas): array
    {
        $hasil = [];

        foreach ($kelas->mahasiswaTerdaftar() as $mahasiswa) {
            $nilaiAkhir = $this->nilaiAkhir($kelas, $mahasiswa);
            $hasil[$mahasiswa->id] = [
                'nilai_akhir' => $nilaiAkhir,
                'huruf' => $this->hurufMutu($nilaiAkhir)?->huruf,
            ];
        }

        return $hasil;
    }
}
