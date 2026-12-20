<?php

namespace App\Services;

use App\Models\BatasNilai;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Mahasiswa;
use App\Models\Nilai;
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

        $hasil = [];

        foreach ($daftarKrs as $krs) {
            $baris = [];
            $totalMutu = 0.0;
            $totalSks = 0;
            $totalSksLulus = 0;

            foreach ($krs->items as $item) {
                $kelas = $item->kelas;
                $mataKuliah = $kelas?->mataKuliah;

                if (! $kelas || ! $mataKuliah) {
                    continue;
                }

                $sah = $this->kelasSah($kelas);
                $nilaiAkhir = $this->nilaiAkhir($kelas, $mahasiswa);
                $batas = $sah ? $this->hurufMutu($nilaiAkhir) : null;

                $baris[] = [
                    'mata_kuliah' => $mataKuliah,
                    'kelas' => $kelas,
                    'sks' => $item->sks,
                    'nilai_akhir' => $sah ? $nilaiAkhir : null,
                    'huruf' => $batas?->huruf,
                    'bobot_ipk' => $batas?->bobot_ipk,
                    'lulus' => $sah && ($batas?->lulus() ?? false),
                    'disahkan' => $sah,
                    'status_nilai' => $kelas->status_nilai,
                ];

                if ($sah && $batas !== null) {
                    $totalSks += $item->sks;
                    $totalMutu += $batas->bobot_ipk * $item->sks;

                    if ($batas->lulus()) {
                        $totalSksLulus += $item->sks;
                    }
                }
            }

            $hasil[] = [
                'tahun_akademik' => $krs->tahunAkademik,
                'items' => $baris,
                'sks' => $totalSks,
                'sks_lulus' => $totalSksLulus,
                'ips' => $totalSks > 0 ? round($totalMutu / $totalSks, 2) : null,
            ];
        }

        return $hasil;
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
