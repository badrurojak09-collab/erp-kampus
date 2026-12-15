<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tagihan extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const STATUS = [
        'belum_bayar' => 'Belum Bayar',
        'sebagian' => 'Sebagian',
        'lunas' => 'Lunas',
    ];

    protected $table = 'tagihan';

    protected $fillable = [
        'nomor',
        'mahasiswa_id',
        'jenis_tagihan_id',
        'tahun_akademik_id',
        'beasiswa_id',
        'nominal',
        'potongan',
        'jatuh_tempo',
        'status',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'potongan' => 'decimal:2',
            'jatuh_tempo' => 'date',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function jenisTagihan(): BelongsTo
    {
        return $this->belongsTo(JenisTagihan::class);
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function beasiswa(): BelongsTo
    {
        return $this->belongsTo(Beasiswa::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function scopeBelumLunas(Builder $query): Builder
    {
        return $query->whereIn('status', ['belum_bayar', 'sebagian']);
    }

    public function scopeLewatJatuhTempo(Builder $query): Builder
    {
        return $query->whereDate('jatuh_tempo', '<', today());
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /**
     * Denda berjalan: nominal tetap bila diatur, jika tidak persen dari nominal.
     * Denda hanya muncul setelah tanggal jatuh tempo terlewati.
     */
    public function dendaTerhitung(): float
    {
        if ($this->jatuh_tempo === null || ! $this->jatuh_tempo->lt(today())) {
            return 0;
        }

        $jenis = $this->jenisTagihan;

        if ($jenis === null) {
            return 0;
        }

        if ((float) $jenis->denda_nominal > 0) {
            return round((float) $jenis->denda_nominal, 2);
        }

        return round((float) $this->nominal * ((float) $jenis->denda_persen / 100), 2);
    }

    public function total(): float
    {
        return max(0, round((float) $this->nominal - (float) $this->potongan + $this->dendaTerhitung(), 2));
    }

    public function totalDibayar(): float
    {
        if ($this->relationLoaded('pembayaran')) {
            return round((float) $this->pembayaran
                ->where('status', 'terverifikasi')
                ->sum('nominal'), 2);
        }

        return round((float) $this->pembayaran()
            ->where('status', 'terverifikasi')
            ->sum('nominal'), 2);
    }

    public function sisa(): float
    {
        return max(0, round($this->total() - $this->totalDibayar(), 2));
    }

    public function statusTersinkron(): string
    {
        $dibayar = $this->totalDibayar();
        $total = $this->total();

        if ($dibayar <= 0) {
            return 'belum_bayar';
        }

        return $dibayar >= $total ? 'lunas' : 'sebagian';
    }

    public function lewatJatuhTempo(): bool
    {
        return $this->jatuh_tempo !== null
            && $this->jatuh_tempo->lt(today())
            && $this->status !== 'lunas';
    }
}
