<?php

namespace App\Models\Concerns;

use App\Models\MasterMutu;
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
        return MasterMutu::label('peringatan_akreditasi', $this->status_kedaluwarsa, self::STATUS_AKREDITASI);
    }

    /**
     * Tingkat peringatan akreditasi: aman, segera (< 6 bulan), kritis (< 3 bulan),
     * kedaluwarsa (sudah lewat), atau belum.
     */
    public function getStatusPeringatanAttribute(): string
    {
        if (! $this->masa_berlaku_akhir) {
            return 'belum';
        }

        if ($this->masa_berlaku_akhir->lt(today())) {
            return 'kedaluwarsa';
        }

        if ($this->masa_berlaku_akhir->lte(today()->addMonths(3))) {
            return 'kritis';
        }

        $batas = today()->addMonths((int) config('pmb.akreditasi_peringatan_bulan', 6));

        return $this->masa_berlaku_akhir->lte($batas) ? 'segera' : 'aman';
    }

    public function getLabelPeringatanAttribute(): string
    {
        $bawaan = [
            'aman' => 'Aman',
            'kritis' => 'Kritis (kurang dari 3 bulan)',
            'segera' => 'Segera Berakhir',
            'kedaluwarsa' => 'Kedaluwarsa',
            'belum' => 'Belum Ada Data',
        ];

        return MasterMutu::label('peringatan_akreditasi', $this->status_peringatan, $bawaan);
    }

    public function getKelasPeringatanAttribute(): string
    {
        return match ($this->status_peringatan) {
            'aman' => 'bg-emerald-100 text-emerald-800',
            'segera' => 'bg-amber-100 text-amber-800',
            'kritis' => 'bg-orange-100 text-orange-800',
            'kedaluwarsa' => 'bg-rose-100 text-rose-800',
            default => 'bg-slate-100 text-slate-600',
        };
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
