<?php

namespace App\Support;

class Terbilang
{
    private const SATUAN = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    public static function angka(float|int $angka): string
    {
        $bulat = (int) floor(abs($angka));

        if ($bulat === 0) {
            return 'nol';
        }

        return trim(self::ucap($bulat));
    }

    public static function rupiah(float|int $angka): string
    {
        $hasil = ucwords(self::angka($angka));

        return $hasil.' rupiah';
    }

    private static function ucap(int $angka): string
    {
        if ($angka < 12) {
            return self::SATUAN[$angka];
        }

        if ($angka < 20) {
            return self::ucap($angka - 10).' belas';
        }

        if ($angka < 100) {
            return self::ucap(intdiv($angka, 10)).' puluh '.self::ucap($angka % 10);
        }

        if ($angka < 200) {
            return 'seratus '.self::ucap($angka - 100);
        }

        if ($angka < 1000) {
            return self::ucap(intdiv($angka, 100)).' ratus '.self::ucap($angka % 100);
        }

        if ($angka < 2000) {
            return 'seribu '.self::ucap($angka - 1000);
        }

        if ($angka < 1000000) {
            return self::ucap(intdiv($angka, 1000)).' ribu '.self::ucap($angka % 1000);
        }

        if ($angka < 1000000000) {
            return self::ucap(intdiv($angka, 1000000)).' juta '.self::ucap($angka % 1000000);
        }

        if ($angka < 1000000000000) {
            return self::ucap(intdiv($angka, 1000000000)).' miliar '.self::ucap($angka % 1000000000);
        }

        return self::ucap(intdiv($angka, 1000000000000)).' triliun '.self::ucap($angka % 1000000000000);
    }
}
