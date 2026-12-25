<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pembayaran extends Model
{
    use HasFactory;

    public const METODE = [
        'transfer' => 'Transfer Bank',
        'tunai' => 'Tunai',
        'va' => 'Virtual Account',
        'e_wallet' => 'E-Wallet',
        'qris' => 'QRIS',
    ];

    public const STATUS = [
        'menunggu' => 'Menunggu Verifikasi',
        'terverifikasi' => 'Terverifikasi',
        'ditolak' => 'Ditolak',
    ];

    protected $table = 'pembayaran';

    protected $fillable = [
        'tagihan_id',
        'nomor_referensi',
        'metode',
        'tanggal_bayar',
        'nominal',
        'status',
        'catatan',
        'diverifikasi_oleh_id',
        'diverifikasi_at',
        'kode_unik',
        'bukti_bayar',
        'bukti_bayar_drive_id',
        'bukti_bayar_penyimpanan',
        'qris_expired_at',
        'nomor_qris',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_bayar' => 'date',
            'nominal' => 'decimal:2',
            'diverifikasi_at' => 'datetime',
            'kode_unik' => 'integer',
            'qris_expired_at' => 'datetime',
        ];
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh_id');
    }

    public function kuitansi(): HasOne
    {
        return $this->hasOne(Kuitansi::class);
    }

    public function getLabelMetodeAttribute(): string
    {
        return self::METODE[$this->metode] ?? $this->metode;
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function isQris(): bool
    {
        return $this->metode === 'qris';
    }

    public function getBuktiUrlAttribute(): ?string
    {
        if ($this->bukti_bayar_drive_id) {
            return route('keuangan.pembayaran.bukti', $this);
        }

        return $this->bukti_bayar ? asset('uploads/'.$this->bukti_bayar) : null;
    }

    public function qrisKedaluwarsa(): bool
    {
        return $this->isQris()
            && $this->status === 'menunggu'
            && $this->qris_expired_at !== null
            && $this->qris_expired_at->isPast();
    }

    public function getSisaDetikQrisAttribute(): int
    {
        if (! $this->isQris() || $this->qris_expired_at === null) {
            return 0;
        }

        return max(0, now()->diffInSeconds($this->qris_expired_at, false));
    }
}
