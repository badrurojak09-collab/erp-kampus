<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EksemplarBuku extends Model
{
    use HasFactory;

    public const STATUS = [
        'tersedia' => 'Tersedia',
        'dipinjam' => 'Dipinjam',
        'rusak' => 'Rusak',
        'hilang' => 'Hilang',
        'dihentikan' => 'Dihentikan',
    ];

    protected $table = 'eksemplar_buku';

    protected $fillable = [
        'buku_id',
        'kode_inventaris',
        'status',
        'lokasi_rak',
        'catatan',
    ];

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class, 'buku_id');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'eksemplar_id');
    }

    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('status', 'tersedia');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Buat eksemplar baru otomatis dengan kode inventaris unik untuk sebuah buku.
     */
    public static function buatOtomatis(Buku $buku, int $jumlah): int
    {
        if ($jumlah < 1) {
            return 0;
        }

        $dibuat = 0;

        for ($i = 0; $i < $jumlah; $i++) {
            static::create([
                'buku_id' => $buku->id,
                'kode_inventaris' => static::kodeBerikutnya($buku),
                'status' => 'tersedia',
                'lokasi_rak' => $buku->lokasi_rak,
            ]);
            $dibuat++;
        }

        $buku->sinkronkanStokDariEksemplar();

        return $dibuat;
    }

    public static function kodeBerikutnya(Buku $buku): string
    {
        $urut = static::query()->where('buku_id', $buku->id)->count() + 1;
        $prefix = 'INV-'.str_pad((string) $buku->id, 4, '0', STR_PAD_LEFT).'-';

        do {
            $kode = $prefix.str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
            $urut++;
        } while (static::query()->where('kode_inventaris', $kode)->exists());

        return $kode;
    }
}
