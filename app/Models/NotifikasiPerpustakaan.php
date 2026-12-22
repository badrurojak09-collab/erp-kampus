<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotifikasiPerpustakaan extends Model
{
    use HasFactory;

    public const JENIS = [
        'reservasi_tersedia' => 'Reservasi Tersedia',
        'jatuh_tempo' => 'Pengingat Jatuh Tempo',
        'denda' => 'Informasi Denda',
        'blokir' => 'Status Keanggotaan',
        'info' => 'Informasi',
    ];

    protected $table = 'notifikasi_perpustakaan';

    protected $fillable = [
        'anggota_id',
        'jenis',
        'judul',
        'pesan',
        'tautan',
        'dibaca_pada',
        'referensi_tipe',
        'referensi_id',
    ];

    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'datetime',
        ];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(AnggotaPerpustakaan::class, 'anggota_id');
    }

    public function scopeBelumDibaca(Builder $query): Builder
    {
        return $query->whereNull('dibaca_pada');
    }

    public function getSudahDibacaAttribute(): bool
    {
        return $this->dibaca_pada !== null;
    }

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? ucfirst($this->jenis);
    }
}
