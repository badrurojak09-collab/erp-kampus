<?php

namespace App\Services;

use App\Models\AkreditasiBorang;
use App\Models\AkreditasiButir;

class AkreditasiPersiapanService
{
    /**
     * Ringkasan persiapan reakreditasi untuk satu prodi atau institusi (prodi_id null).
     *
     * @return array<string, mixed>
     */
    public function ringkasan(?int $prodiId): array
    {
        $borang = AkreditasiBorang::query()
            ->where('prodi_id', $prodiId)
            ->orderBy('id')
            ->get();

        $butir = AkreditasiButir::query()
            ->where('prodi_id', $prodiId)
            ->orderBy('id')
            ->get();

        $borangLengkap = $borang->filter(fn (AkreditasiBorang $item) => filled($item->file))->count();
        $butirAda = $butir->filter(fn (AkreditasiButir $item) => $item->status === 'ada')->count();

        return [
            'borang' => $borang,
            'butir' => $butir,
            'borang_lengkap' => $borangLengkap,
            'butir_ada' => $butirAda,
            'persentase_kelengkapan' => $borang->count() > 0
                ? (int) round($borangLengkap / $borang->count() * 100)
                : 0,
            'persentase_butir' => $butir->count() > 0
                ? (int) round($butirAda / $butir->count() * 100)
                : 0,
        ];
    }
}
