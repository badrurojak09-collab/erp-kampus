<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservasiPerpustakaan extends Model
{
    use HasFactory;

    public const STATUS = [
        'menunggu' => 'Menunggu',
        'tersedia' => 'Siap Diambil',
        'diambil' => 'Diambil',
        'batal' => 'Dibatalkan',
        'kedaluwarsa' => 'Kedaluwarsa',
    ];

    protected $table = 'reservasi_perpustakaan';

    protected $fillable = [
        'buku_id',
        'anggota_id',
        'status',
        'tanggal_reservasi',
        'tersedia_pada',
        'batas_ambil',
        'diambil_pada',
        'dibatalkan_pada',
        'peminjaman_id',
        'eksemplar_id',
        'catatan',
        'diproses_oleh_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_reservasi' => 'datetime',
            'tersedia_pada' => 'datetime',
            'batas_ambil' => 'datetime',
            'diambil_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'buku_id');
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(AnggotaPerpustakaan::class, 'anggota_id');
    }

    public function eksemplar(): BelongsTo
    {
        return $this->belongsTo(EksemplarBuku::class, 'eksemplar_id');
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class, 'peminjaman_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', ['menunggu', 'tersedia']);
    }

    public function scopeMenunggu(Builder $query): Builder
    {
        return $query->where('status', 'menunggu');
    }

    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('status', 'tersedia');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? ucfirst($this->status);
    }

    public function getUrutanAntreanAttribute(): ?int
    {
        if (! in_array($this->status, ['menunggu', 'tersedia'], true)) {
            return null;
        }

        if ($this->status === 'tersedia') {
            return 1;
        }

        $lebihAwal = static::query()
            ->where('buku_id', $this->buku_id)
            ->where('status', 'menunggu')
            ->where('id', '<=', $this->id)
            ->count();

        $sedangTersedia = static::query()
            ->where('buku_id', $this->buku_id)
            ->where('status', 'tersedia')
            ->count();

        return $sedangTersedia + $lebihAwal;
    }
}
