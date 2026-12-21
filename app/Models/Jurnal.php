<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jurnal extends Model
{
    public const SUMBER = [
        'pembayaran' => 'Pembayaran',
        'pembayaran_qris' => 'Pembayaran QRIS',
        'pembalikan' => 'Pembalikan',
        'manual' => 'Manual',
    ];

    protected $table = 'jurnal';

    protected $fillable = [
        'tanggal',
        'nomor',
        'keterangan',
        'sumber',
        'referensi_type',
        'referensi_id',
        'dibalik_dari_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function detail(): HasMany
    {
        return $this->hasMany(JurnalDetail::class, 'jurnal_id');
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTotalDebitAttribute(): float
    {
        return (float) $this->detail->sum('debit');
    }

    public function getTotalKreditAttribute(): float
    {
        return (float) $this->detail->sum('kredit');
    }

    public function getLabelSumberAttribute(): string
    {
        return self::SUMBER[$this->sumber] ?? $this->sumber;
    }
}
