<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Peminjaman extends Model
{
    use HasFactory;

    public const STATUS = [
        'dipinjam' => 'Dipinjam',
        'dikembalikan' => 'Dikembalikan',
    ];

    public const KONDISI_KEMBALI = [
        'baik' => 'Baik',
        'rusak' => 'Rusak',
        'hilang' => 'Hilang',
    ];

    public const STATUS_DENDA = [
        'tidak_ada' => 'Tidak Ada',
        'belum_lunas' => 'Belum Lunas',
        'sebagian' => 'Dibayar Sebagian',
        'lunas' => 'Lunas',
        'dibebaskan' => 'Dibebaskan',
    ];

    protected $table = 'peminjaman';

    protected $fillable = [
        'buku_id',
        'eksemplar_id',
        'anggota_id',
        'tanggal_pinjam',
        'jatuh_tempo',
        'jumlah_perpanjangan',
        'tanggal_perpanjangan_terakhir',
        'tanggal_kembali',
        'status',
        'kondisi_kembali',
        'catatan',
        'denda',
        'denda_dibayar',
        'denda_dibebaskan',
        'alasan_pembebasan_denda',
        'denda_dibebaskan_oleh_id',
        'denda_dibebaskan_pada',
        'diproses_oleh_id',
        'diperpanjang_oleh_id',
        'dikembalikan_oleh_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'jatuh_tempo' => 'date',
            'tanggal_perpanjangan_terakhir' => 'date',
            'tanggal_kembali' => 'date',
            'jumlah_perpanjangan' => 'integer',
            'denda' => 'decimal:2',
            'denda_dibayar' => 'decimal:2',
            'denda_dibebaskan' => 'boolean',
            'denda_dibebaskan_pada' => 'datetime',
        ];
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class);
    }

    public function eksemplar(): BelongsTo
    {
        return $this->belongsTo(EksemplarBuku::class, 'eksemplar_id');
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(AnggotaPerpustakaan::class, 'anggota_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh_id');
    }

    public function petugasPerpanjang(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperpanjang_oleh_id');
    }

    public function petugasKembali(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikembalikan_oleh_id');
    }

    public function petugasBebasDenda(): BelongsTo
    {
        return $this->belongsTo(User::class, 'denda_dibebaskan_oleh_id');
    }

    public function pembayaranDenda(): HasMany
    {
        return $this->hasMany(PembayaranDendaPerpustakaan::class, 'peminjaman_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'dipinjam');
    }

    public function scopeTerlambat(Builder $query): Builder
    {
        return $query->where('status', 'dipinjam')->whereDate('jatuh_tempo', '<', now()->toDateString());
    }

    public function scopeBerdenda(Builder $query): Builder
    {
        return $query->where('denda', '>', 0);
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

    public function getLabelKondisiKembaliAttribute(): string
    {
        $kondisi = $this->kondisi_kembali ?: 'baik';

        return self::KONDISI_KEMBALI[$kondisi] ?? ucfirst($kondisi);
    }

    public function getSisaDendaAttribute(): float
    {
        if ($this->denda_dibebaskan) {
            return 0.0;
        }

        return max(0.0, round((float) $this->denda - (float) $this->denda_dibayar, 2));
    }

    public function getStatusDendaAttribute(): string
    {
        if ((float) $this->denda <= 0) {
            return 'tidak_ada';
        }

        if ($this->denda_dibebaskan) {
            return 'dibebaskan';
        }

        if ($this->sisa_denda <= 0.0) {
            return 'lunas';
        }

        if ((float) $this->denda_dibayar > 0) {
            return 'sebagian';
        }

        return 'belum_lunas';
    }

    public function getLabelStatusDendaAttribute(): string
    {
        return self::STATUS_DENDA[$this->status_denda] ?? $this->status_denda;
    }
}
