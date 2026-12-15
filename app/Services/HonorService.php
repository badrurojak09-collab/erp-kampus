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

        return $daftarDosen->map(function (Dosen $dosen) use ($tarif) {
            $kelas = $dosen->kelas;
            $totalSks = (int) $kelas->sum(fn (Kelas $item) => (int) $item->mataKuliah?->sks);
            $jamMinggu = (float) $kelas->sum(fn (Kelas $item) => $this->durasiJam($item->jam_mulai, $item->jam_selesai));
            $jamSemester = $jamMinggu * (int) config('sdm.pertemuan_per_semester', 16);

            $honorSemester = 0.0;

            if ($tarif !== null) {
                $honorSemester = $tarif->dasar === 'per_jam'
                    ? $jamSemester * (float) $tarif->nominal
                    : $totalSks * (float) $tarif->nominal;
            }

            $bulan = max(1, (int) config('sdm.bulan_per_semester', 6));

            return [
                'dosen' => $dosen,
                'jumlah_kelas' => $kelas->count(),
                'total_sks' => $totalSks,
                'jam_minggu' => round($jamMinggu, 2),
                'jam_semester' => round($jamSemester, 2),
                'honor_semester' => round($honorSemester, 2),
                'honor_bulanan' => round($honorSemester / $bulan, 2),
            ];
        });
    }

    /**
     * @return array<int, array{bulan:int, label:string, tahun:int}>
     */
    public function bulanSemester(TahunAkademik $tahunAkademik): array
    {
        [$tahunAwal, $tahunAkhir] = array_pad(explode('/', $tahunAkademik->tahun), 2, null);
        $tahunAwal = (int) $tahunAwal;
        $tahunAkhir = $tahunAkhir !== null ? (int) $tahunAkhir : $tahunAwal + 1;

        $bulan = $tahunAkademik->semester === 'genap'
            ? [1, 2, 3, 4, 5, 6]
            : [7, 8, 9, 10, 11, 12];

        return array_map(function (int $angka) use ($tahunAwal, $tahunAkhir) {
            $tahun = $angka >= 7 ? $tahunAwal : $tahunAkhir;

            return [
                'bulan' => $angka,
                'tahun' => $tahun,
                'label' => $tahun.'-'.str_pad((string) $angka, 2, '0', STR_PAD_LEFT),
            ];
        }, $bulan);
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
