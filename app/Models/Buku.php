<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Buku extends Model
{
    use HasFactory;
    use PunyaPencarian;
    use SoftDeletes;

    protected $table = 'buku';

    protected $fillable = [
        'judul',
        'pengarang',
        'penerbit',
        'tahun',
        'isbn',
        'edisi',
        'bahasa',
        'kategori',
        'kategori_buku_id',
        'jumlah_salinan',
        'salinan_tersedia',
        'sinopsis',
        'cover',
        'lokasi_rak',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'kategori_buku_id' => 'integer',
            'jumlah_salinan' => 'integer',
            'salinan_tersedia' => 'integer',
        ];
    }

    public function kategoriBuku(): BelongsTo
    {
        return $this->belongsTo(KategoriBuku::class, 'kategori_buku_id');
    }

    public function eksemplar(): HasMany
    {
        return $this->hasMany(EksemplarBuku::class, 'buku_id');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }

    public function reservasi(): HasMany
    {
        return $this->hasMany(ReservasiPerpustakaan::class, 'buku_id');
    }

    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('salinan_tersedia', '>', 0);
    }

    public function scopeHabis(Builder $query): Builder
    {
        return $query->where('salinan_tersedia', '<=', 0);
    }

    public function getSedangDipinjamAttribute(): int
    {
        return max(0, $this->jumlah_salinan - $this->salinan_tersedia);
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->cover ? asset('uploads/'.$this->cover) : null;
    }

    public function getCoverAdaAttribute(): bool
    {
        return $this->cover !== null && $this->cover !== '' && is_file(public_path('uploads/'.$this->cover));
    }

    public function getLabelKategoriAttribute(): string
    {
        if ($this->relationLoaded('kategoriBuku') && $this->kategoriBuku !== null) {
            return $this->kategoriBuku->label_lengkap;
        }

        return $this->kategori ?: 'Umum';
    }

    /**
     * Hitung ulang jumlah_salinan dan salinan_tersedia dari tabel eksemplar bila tersedia.
     */
    public function sinkronkanStokDariEksemplar(): void
    {
        $totalAktif = $this->eksemplar()->where('status', '!=', 'dihentikan')->count();
        $totalSemua = $this->eksemplar()->count();

        if ($totalSemua === 0) {
            return;
        }

        $tersedia = $this->eksemplar()->where('status', 'tersedia')->count();

        $this->updateQuietly([
            'jumlah_salinan' => $totalAktif,
            'salinan_tersedia' => $tersedia,
        ]);
    }
}
