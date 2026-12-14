<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class Tanggal
{
    /**
     * Ubah tanggal menjadi format Indonesia, contoh: 14 Desember 2026.
     */
    public static function format(CarbonInterface|string|null $tanggal, string $pola = 'd F Y'): string
    {
        if (blank($tanggal)) {
            return '-';
        }

        return Carbon::parse($tanggal)->locale('id')->translatedFormat($pola);
    }
}
