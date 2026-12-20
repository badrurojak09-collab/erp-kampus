<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\PengaturanSistem;
use App\Models\TahunAkademik;
use Illuminate\Support\Carbon;

class KalenderAkademikService
{
    /**
     * Rentang semester. Bila tanggal akademik belum diisi, pakai rentang bawaan
     * lama (ganjil Juli-Desember, genap Januari-Juni) agar data lama tetap jalan.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function rentang(TahunAkademik $tahunAkademik): array
    {
        if ($tahunAkademik->tanggal_mulai !== null && $tahunAkademik->tanggal_selesai !== null) {
            $mulai = $tahunAkademik->tanggal_mulai->copy()->startOfDay();
            $selesai = $tahunAkademik->tanggal_selesai->copy()->endOfDay();

            if ($selesai->gte($mulai)) {
                return [$mulai, $selesai];
            }

            return [$selesai->copy()->startOfDay(), $mulai->copy()->endOfDay()];
        }

        [$tahunAwal, $tahunAkhir] = $this->tahunPecah($tahunAkademik);

        if ($tahunAkademik->semester === 'genap') {
            return [Carbon::create($tahunAkhir, 1, 1)->startOfDay(), Carbon::create($tahunAkhir, 6, 30)->endOfDay()];
        }

        return [Carbon::create($tahunAwal, 7, 1)->startOfDay(), Carbon::create($tahunAwal, 12, 31)->endOfDay()];
    }

    /**
     * Daftar bulan dalam rentang semester.
     *
     * @return array<int, array{bulan:int, tahun:int, label:string}>
     */
    public function daftarBulan(TahunAkademik $tahunAkademik): array
    {
        if ($tahunAkademik->tanggal_mulai === null || $tahunAkademik->tanggal_selesai === null) {
            [$tahunAwal, $tahunAkhir] = $this->tahunPecah($tahunAkademik);
            $daftar = $tahunAkademik->semester === 'genap' ? [1, 2, 3, 4, 5, 6] : [7, 8, 9, 10, 11, 12];

            return array_map(function (int $angka) use ($tahunAwal, $tahunAkhir) {
                $tahun = $angka >= 7 ? $tahunAwal : $tahunAkhir;

                return [
                    'bulan' => $angka,
                    'tahun' => $tahun,
                    'label' => $tahun.'-'.str_pad((string) $angka, 2, '0', STR_PAD_LEFT),
                ];
            }, $daftar);
        }

        [$mulai] = $this->rentang($tahunAkademik);
        [, $selesai] = $this->rentang($tahunAkademik);

        $bulan = $mulai->copy()->startOfMonth();
        $akhir = $selesai->copy()->startOfMonth();
        $hasil = [];
        $batas = 0;

        while ($bulan->lte($akhir) && $batas < 36) {
            $hasil[] = [
                'bulan' => (int) $bulan->month,
                'tahun' => (int) $bulan->year,
                'label' => $bulan->format('Y-m'),
            ];
            $bulan->addMonth();
            $batas++;
        }

        return $hasil;
    }

    public function jumlahBulan(TahunAkademik $tahunAkademik): int
    {
        return max(1, count($this->daftarBulan($tahunAkademik)));
    }

    public function jumlahPertemuan(TahunAkademik $tahunAkademik): int
    {
        $jumlah = $tahunAkademik->jumlah_pertemuan
            ?: PengaturanSistem::aktif()->pertemuan_per_semester
            ?: config('sdm.pertemuan_per_semester', 16);

        return max(1, (int) $jumlah);
    }

    /**
     * Tanggal pertemuan mingguan sesuai hari kelas dalam rentang semester.
     * Tidak membatasi hari kerja atau jam, sehingga kelas malam dan akhir pekan didukung.
     *
     * @return array<int, Carbon>
     */
    public function tanggalPertemuan(TahunAkademik $tahunAkademik, ?string $hari, ?int $jumlah = null): array
    {
        $hari = strtolower((string) $hari);

        if (! array_key_exists($hari, Kelas::HARI)) {
            return [];
        }

        $target = array_search($hari, array_keys(Kelas::HARI), true) + 1;
        $jumlah ??= $this->jumlahPertemuan($tahunAkademik);
        [$mulai, $selesai] = $this->rentang($tahunAkademik);

        $tanggal = $mulai->copy();

        while ($tanggal->dayOfWeekIso !== $target && $tanggal->lte($selesai)) {
            $tanggal->addDay();
        }

        $hasil = [];

        for ($i = 0; $i < $jumlah; $i++) {
            if ($tanggal->gt($selesai)) {
                break;
            }

            $hasil[] = $tanggal->copy();
            $tanggal->addWeek();
        }

        return $hasil;
    }

    /**
     * Tanggal-tanggal proses akademik (masa KRS, input nilai, pengesahan nilai).
     *
     * @return array<int, array{nama:string, mulai:Carbon|null, selesai:Carbon|null, keterangan:string}>
     */
    public function prosesAkademik(TahunAkademik $tahunAkademik): array
    {
        $daftar = [];

        if ($tahunAkademik->krs_mulai_at !== null || $tahunAkademik->krs_selesai_at !== null) {
            $daftar[] = [
                'nama' => 'Masa KRS',
                'mulai' => $tahunAkademik->krs_mulai_at,
                'selesai' => $tahunAkademik->krs_selesai_at,
                'keterangan' => 'Mahasiswa dapat menambah kelas dan mengajukan KRS.',
            ];
        }

        if ($tahunAkademik->nilai_mulai_at !== null || $tahunAkademik->nilai_selesai_at !== null) {
            $daftar[] = [
                'nama' => 'Masa Input Nilai',
                'mulai' => $tahunAkademik->nilai_mulai_at,
                'selesai' => $tahunAkademik->nilai_selesai_at,
                'keterangan' => 'Dosen dapat mengisi dan mengubah nilai kelas.',
            ];
        }

        if ($tahunAkademik->nilai_sah_at !== null) {
            $daftar[] = [
                'nama' => 'Pengesahan Nilai (Kunci Otomatis)',
                'mulai' => $tahunAkademik->nilai_sah_at->copy()->startOfDay(),
                'selesai' => null,
                'keterangan' => 'Nilai terkunci otomatis dan dianggap final untuk KHS.',
            ];
        }

        return $daftar;
    }

    /**
     * @return array{0:int, 1:int}
     */
    private function tahunPecah(TahunAkademik $tahunAkademik): array
    {
        [$tahunAwal, $tahunAkhir] = array_pad(explode('/', (string) $tahunAkademik->tahun), 2, null);
        $tahunAwal = (int) $tahunAwal;
        $tahunAkhir = $tahunAkhir !== null && $tahunAkhir !== '' ? (int) $tahunAkhir : $tahunAwal + 1;

        return [$tahunAwal, $tahunAkhir];
    }
}
