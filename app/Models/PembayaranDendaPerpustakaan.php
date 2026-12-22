<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembayaranDendaPerpustakaan extends Model
{
    use HasFactory;

    public const METODE = [
        'tunai' => 'Tunai',
        'transfer' => 'Transfer Bank',
        'qris' => 'QRIS',
        'lainnya' => 'Lainnya',
    ];

    protected $table = 'pembayaran_denda_perpustakaan';

    protected $fillable = [
        'peminjaman_id',
        'anggota_id',
        'jumlah',
        'metode',
        'tanggal_bayar',
        'catatan',
        'diterima_oleh_id',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'tanggal_bayar' => 'date',
        ];
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class, 'peminjaman_id');
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(AnggotaPerpustakaan::class, 'anggota_id');
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh_id');
    }

    public function getLabelMetodeAttribute(): string
    {
        return self::METODE[$this->metode] ?? ucfirst($this->metode);
    }
}
