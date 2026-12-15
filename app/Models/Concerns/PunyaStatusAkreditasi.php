<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait PunyaStatusAkreditasi
{
    public const STATUS_AKREDITASI = [
        'aman' => 'Aman',
        'segera' => 'Segera Berakhir',
        'kedaluwarsa' => 'Kedaluwarsa',
        'belum' => 'Belum Ada Data',
    ];

    public function getStatusKedaluwarsaAttribute(): string
    {
        if (! $this->masa_berlaku_akhir) {
            return 'belum';
        }

        if ($this->masa_berlaku_akhir->lt(today())) {
            return 'kedaluwarsa';
        }

        $batas = today()->addMonths((int) config('pmb.akreditasi_peringatan_bulan', 6));

        return $this->masa_berlaku_akhir->lte($batas) ? 'segera' : 'aman';
    }

    public function getLabelStatusKedaluwarsaAttribute(): string
    {
        return self::STATUS_AKREDITASI[$this->status_kedaluwarsa] ?? $this->status_kedaluwarsa;
    }

    public function getSisaHariAttribute(): ?int
    {
        if (! $this->masa_berlaku_akhir) {
            return null;
        }

        return (int) today()->diffInDays($this->masa_berlaku_akhir, false);
    }

    public function scopeAkanKedaluwarsa(Builder $query): Builder
    {
        $batas = today()->addMonths((int) config('pmb.akreditasi_peringatan_bulan', 6));

        return $query->whereNotNull('masa_berlaku_akhir')
            ->whereDate('masa_berlaku_akhir', '>=', today()->toDateString())
            ->whereDate('masa_berlaku_akhir', '<=', $batas->toDateString());
    }
}
