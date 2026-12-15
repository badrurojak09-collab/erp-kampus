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
    ];

    protected function casts(): array
    {
        return [
            'tanggal_bayar' => 'date',
            'nominal' => 'decimal:2',
            'diverifikasi_at' => 'datetime',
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
}
