<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Peminjaman extends Model
{
    use HasFactory;

    public const STATUS = [
        'dipinjam' => 'Dipinjam',
        'dikembalikan' => 'Dikembalikan',
    ];

    protected $table = 'peminjaman';

    protected $fillable = [
        'buku_id',
        'anggota_id',
        'tanggal_pinjam',
        'jatuh_tempo',
        'tanggal_kembali',
        'status',
        'denda',
        'diproses_oleh_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'jatuh_tempo' => 'date',
            'tanggal_kembali' => 'date',
            'denda' => 'decimal:2',
        ];
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class);
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(AnggotaPerpustakaan::class, 'anggota_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'dipinjam');
    }

    public function scopeTerlambat(Builder $query): Builder
    {
        return $query->where('status', 'dipinjam')->whereDate('jatuh_tempo', '<', now()->toDateString());
    }

    public function getHariTerlambatAttribute(): int
    {
        $pembanding = $this->status === 'dikembalikan' ? $this->tanggal_kembali : now();

        if ($pembanding === null || $this->jatuh_tempo === null || $pembanding->lte($this->jatuh_tempo)) {
            return 0;
        }

        return (int) $this->jatuh_tempo->diffInDays($pembanding);
    }

    public function getLabelStatusAttribute(): string
    {
        if ($this->status === 'dikembalikan') {
            return 'Dikembalikan';
        }

        return $this->hari_terlambat > 0 ? 'Terlambat' : 'Dipinjam';
    }
}
