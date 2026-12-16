<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\TahunAkademik;
use App\Models\TarifHonor;
use Illuminate\Support\Collection;

class HonorService
{
    public function tarifAktif(): ?TarifHonor
    {
        return TarifHonor::query()
            ->where('is_aktif', true)
            ->latest('id')
            ->first();
    }

    /**
     * Rekap beban mengajar dan honor dosen pada satu semester.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function rekap(TahunAkademik $tahunAkademik, ?int $prodiId = null, ?int $dosenId = null): Collection
    {
        $tarif = $this->tarifAktif();
        $kalender = app(KalenderAkademikService::class);
        $jumlahPertemuan = $kalender->jumlahPertemuan($tahunAkademik);
        $jumlahBulan = $kalender->jumlahBulan($tahunAkademik);

        $daftarDosen = Dosen::query()
            ->when($prodiId !== null, fn ($query) => $query->where('prodi_id', $prodiId))
            ->when($dosenId !== null, fn ($query) => $query->whereKey($dosenId))
            ->with([
                'prodi',
                'kelas' => fn ($query) => $query->where('tahun_akademik_id', $tahunAkademik->id)
                    ->with('mataKuliah'),
            ])
            ->orderBy('nama')
            ->get();

        return $daftarDosen->map(function (Dosen $dosen) use ($tarif, $jumlahPertemuan, $jumlahBulan) {
            $kelas = $dosen->kelas;
            $totalSks = (int) $kelas->sum(fn (Kelas $item) => (int) $item->mataKuliah?->sks);
            $jamMinggu = (float) $kelas->sum(fn (Kelas $item) => $this->durasiJam($item->jam_mulai, $item->jam_selesai));
            $jamSemester = $jamMinggu * $jumlahPertemuan;

            $honorSemester = 0.0;

            if ($tarif !== null) {
                $honorSemester = $tarif->dasar === 'per_jam'
                    ? $jamSemester * (float) $tarif->nominal
                    : $totalSks * (float) $tarif->nominal;
            }

            return [
                'dosen' => $dosen,
                'jumlah_kelas' => $kelas->count(),
                'total_sks' => $totalSks,
                'jam_minggu' => round($jamMinggu, 2),
                'jam_semester' => round($jamSemester, 2),
                'honor_semester' => round($honorSemester, 2),
                'honor_bulanan' => round($honorSemester / max(1, $jumlahBulan), 2),
            ];
        });
    }

    /**
     * Rekap honor dosen dikelompokkan per program studi.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function rekapPerProdi(TahunAkademik $tahunAkademik, ?int $prodiId = null, ?int $dosenId = null): Collection
    {
        return $this->rekap($tahunAkademik, $prodiId, $dosenId)
            ->groupBy(fn (array $baris) => $baris['dosen']->prodi_id ?? 0)
            ->map(function (Collection $grup) {
                $prodi = $grup->first()['dosen']->prodi;

                return [
                    'prodi' => $prodi,
                    'nama_prodi' => $prodi?->nama_lengkap ?? 'Tanpa Program Studi',
                    'jumlah_dosen' => $grup->count(),
                    'jumlah_kelas' => (int) $grup->sum('jumlah_kelas'),
                    'total_sks' => (int) $grup->sum('total_sks'),
                    'jam_minggu' => round((float) $grup->sum('jam_minggu'), 2),
                    'jam_semester' => round((float) $grup->sum('jam_semester'), 2),
                    'honor_semester' => round((float) $grup->sum('honor_semester'), 2),
                    'honor_bulanan' => round((float) $grup->sum('honor_bulanan'), 2),
                ];
            })
            ->sortBy('nama_prodi')
            ->values();
    }

    /**
     * @return array<int, array{bulan:int, label:string, tahun:int}>
     */
    public function bulanSemester(TahunAkademik $tahunAkademik): array
    {
        return app(KalenderAkademikService::class)->daftarBulan($tahunAkademik);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function rekapBulanan(TahunAkademik $tahunAkademik, ?int $prodiId = null, ?int $dosenId = null): Collection
    {
        $bulan = $this->bulanSemester($tahunAkademik);

        return $this->rekap($tahunAkademik, $prodiId, $dosenId)
            ->flatMap(fn (array $baris) => collect($bulan)->map(fn (array $item) => [
                'dosen' => $baris['dosen'],
                'bulan' => $item['label'],
                'honor' => $baris['honor_bulanan'],
            ]));
    }

    /**
     * Amankan sel teks CSV dari injeksi formula saat dibuka di Excel.
     */
    public function amanCsv(mixed $nilai): string
    {
        $teks = (string) $nilai;
        $awal = ltrim($teks);

        if ($awal !== '' && in_array($awal[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$teks;
        }

        return $teks;
    }

    private function durasiJam(?string $mulai, ?string $selesai): float
    {
        if (! $mulai || ! $selesai) {
            return 0.0;
        }

        $awal = strtotime('1970-01-01 '.$mulai);
        $akhir = strtotime('1970-01-01 '.$selesai);

        return max(0.0, ($akhir - $awal) / 3600);
    }
}
