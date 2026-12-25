<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\KrsItem;
use App\Models\Mahasiswa;
use App\Models\PengaturanSistem;
use App\Models\TahunAkademik;
use Illuminate\Support\Collection;

class RekapPresensiService
{
    public const AMAN = 'aman';

    public const PERINGATAN = 'peringatan';

    public const TIDAK_MEMENUHI = 'tidak_memenuhi';

    public const LABEL_STATUS = [
        self::AMAN => 'Aman',
        self::PERINGATAN => 'Peringatan',
        self::TIDAK_MEMENUHI => 'Tidak Memenuhi',
    ];

    public function ambang(): float
    {
        return PengaturanSistem::kehadiranMinimal();
    }

    public function ambangPeringatan(): float
    {
        return PengaturanSistem::ambangPeringatanAbsen();
    }

    public function ambangPeringatanAbsen(): float
    {
        return $this->ambangPeringatan();
    }

    public function statusUntuk(?float $persentase, float $ambang, ?float $ambangPeringatan = null): string
    {
        $ambangPeringatan ??= $this->ambangPeringatan();

        if ($persentase === null) {
            return self::AMAN;
        }

        if ($persentase >= $ambang) {
            return self::AMAN;
        }

        if ($persentase >= $ambang - $ambangPeringatan) {
            return self::PERINGATAN;
        }

        return self::TIDAK_MEMENUHI;
    }

    public function labelStatus(string $status): string
    {
        return self::LABEL_STATUS[$status] ?? $status;
    }

    /**
     * Ringkasan kehadiran satu mahasiswa pada satu kelas.
     *
     * @return array{hadir:int, izin:int, sakit:int, alfa:int, total:int, persentase:float|null, status:string, memenuhi:bool|null}
     */
    public function ringkas(Kelas $kelas, Mahasiswa $mahasiswa, ?float $ambang = null): array
    {
        $ambang ??= $this->ambang();

        $jumlah = $kelas->absensi()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $hadir = (int) ($jumlah['hadir'] ?? 0);
        $izin = (int) ($jumlah['izin'] ?? 0);
        $sakit = (int) ($jumlah['sakit'] ?? 0);
        $alfa = (int) ($jumlah['alfa'] ?? 0);
        $total = $hadir + $izin + $sakit + $alfa;
        $persentase = $total > 0 ? round($hadir / $total * 100, 2) : null;
        $status = $this->statusUntuk($persentase, $ambang);

        return [
            'hadir' => $hadir,
            'izin' => $izin,
            'sakit' => $sakit,
            'alfa' => $alfa,
            'total' => $total,
            'persentase' => $persentase,
            'status' => $status,
            'memenuhi' => $persentase === null ? null : $persentase >= $ambang,
        ];
    }

    /**
     * Rekap seluruh mahasiswa terdaftar pada satu kelas.
     *
     * @return array{ambang:float, total_pertemuan:int, baris:array<int, array{mahasiswa:Mahasiswa, hadir:int, izin:int, sakit:int, alfa:int, total:int, persentase:float|null, status:string, memenuhi:bool|null}>}
     */
    public function rekapKelas(Kelas $kelas): array
    {
        $ambang = $this->ambang();
        $mahasiswa = $kelas->mahasiswaTerdaftar();

        $dataAbsensi = $kelas->absensi()
            ->selectRaw('mahasiswa_id, status, count(*) as jumlah')
            ->groupBy('mahasiswa_id', 'status')
            ->get()
            ->groupBy('mahasiswa_id');

        $totalPertemuan = (int) $kelas->absensi()->distinct()->count('pertemuan');

        $baris = [];

        foreach ($mahasiswa as $mhs) {
            $rekapMhs = $dataAbsensi->get($mhs->id, collect())->pluck('jumlah', 'status');

            $hadir = (int) ($rekapMhs['hadir'] ?? 0);
            $izin = (int) ($rekapMhs['izin'] ?? 0);
            $sakit = (int) ($rekapMhs['sakit'] ?? 0);
            $alfa = (int) ($rekapMhs['alfa'] ?? 0);
            $total = $hadir + $izin + $sakit + $alfa;
            $persentase = $total > 0 ? round($hadir / $total * 100, 2) : null;

            $baris[] = [
                'mahasiswa' => $mhs,
                'hadir' => $hadir,
                'izin' => $izin,
                'sakit' => $sakit,
                'alfa' => $alfa,
                'total' => $total,
                'persentase' => $persentase,
                'status' => $this->statusUntuk($persentase, $ambang),
                'memenuhi' => $persentase === null ? null : $persentase >= $ambang,
            ];
        }

        return [
            'ambang' => $ambang,
            'total_pertemuan' => $totalPertemuan,
            'baris' => $baris,
        ];
    }

    /**
     * Rekap presensi mahasiswa pada seluruh kelas semester berjalan (atau tahun akademik tertentu).
     *
     * @return array{ambang:float, baris:array<int, array{kelas:Kelas, ringkasan:array<string, mixed>}>}
     */
    public function rekapMahasiswa(Mahasiswa $mahasiswa, ?TahunAkademik $tahunAkademik = null): array
    {
        $tahunAkademik ??= TahunAkademik::aktif()->first();
        $ambang = $this->ambang();

        if ($tahunAkademik === null) {
            return ['ambang' => $ambang, 'baris' => []];
        }

        $items = KrsItem::query()
            ->whereHas('krs', fn ($query) => $query
                ->where('mahasiswa_id', $mahasiswa->id)
                ->where('status', 'disetujui')
                ->where('tahun_akademik_id', $tahunAkademik->id))
            ->with(['kelas.mataKuliah'])
            ->get();

        $baris = [];

        foreach ($items as $item) {
            if ($item->kelas === null) {
                continue;
            }

            $baris[] = [
                'kelas' => $item->kelas,
                'ringkasan' => $this->ringkas($item->kelas, $mahasiswa, $ambang),
            ];
        }

        return ['ambang' => $ambang, 'baris' => $baris];
    }

    /**
     * Simpan flag syarat kehadiran ke krs_item untuk kelas ini.
     */
    public function perbaruiFlagKelas(Kelas $kelas): void
    {
        $rekap = $this->rekapKelas($kelas);
        $peta = collect($rekap['baris'])->keyBy(fn (array $baris) => $baris['mahasiswa']->id);

        $items = KrsItem::query()
            ->where('kelas_id', $kelas->id)
            ->whereHas('krs', fn ($query) => $query->where('status', 'disetujui'))
            ->get();

        foreach ($items as $item) {
            $data = $peta->get($item->krs?->mahasiswa_id ?? 0);

            if ($data === null) {
                continue;
            }

            $item->update(['memenuhi_kehadiran' => $data['memenuhi']]);
        }
    }

    /**
     * Peta status kehadiran per kelas untuk halaman KRS mahasiswa.
     *
     * @param  Collection<int, KrsItem>  $items
     * @return array<int, array<string, mixed>>
     */
    public function ringkasUntukItems(Collection $items, Mahasiswa $mahasiswa): array
    {
        $ambang = $this->ambang();
        $hasil = [];

        foreach ($items as $item) {
            if ($item->kelas === null) {
                continue;
            }

            $hasil[$item->kelas_id] = $this->ringkas($item->kelas, $mahasiswa, $ambang);
        }

        return $hasil;
    }
}
