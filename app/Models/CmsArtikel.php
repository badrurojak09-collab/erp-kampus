<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class CmsArtikel extends Model
{
    public const TIPE = [
        'berita' => 'Berita',
        'agenda' => 'Agenda',
    ];

    public const STATUS = [
        'draft' => 'Draft',
        'publish' => 'Terbit',
    ];

    protected $table = 'cms_artikel';

    protected $fillable = [
        'tipe',
        'judul',
        'slug',
        'ringkasan',
        'isi',
        'gambar',
        'tanggal_publikasi',
        'tanggal_acara',
        'waktu_acara',
        'lokasi',
        'is_unggulan',
        'status',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_publikasi' => 'date',
            'tanggal_acara' => 'date',
            'is_unggulan' => 'boolean',
        ];
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeTerbit(Builder $query): Builder
    {
        return $query->where('status', 'publish');
    }

    public function scopeBerita(Builder $query): Builder
    {
        return $query->where('tipe', 'berita');
    }

    public function scopeAgenda(Builder $query): Builder
    {
        return $query->where('tipe', 'agenda');
    }

    public function getGambarUrlAttribute(): ?string
    {
        return $this->gambar ? asset('uploads/'.$this->gambar) : null;
    }

    public function getLabelTipeAttribute(): string
    {
        return self::TIPE[$this->tipe] ?? $this->tipe;
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getRingkasanTampilAttribute(): string
    {
        $ringkasan = trim((string) ($this->ringkasan ?? ''));

        if ($ringkasan !== '') {
            return $ringkasan;
        }

        return Str::limit(trim(strip_tags((string) $this->isi)), 160);
    }

    public static function buatSlugUnik(string $judul, ?int $abaikanId = null): string
    {
        $dasar = Str::slug($judul);
        $dasar = $dasar !== '' ? Str::limit($dasar, 190, '') : 'artikel';
        $slug = $dasar;
        $counter = 2;

        while (
            static::query()
                ->when($abaikanId !== null, fn (Builder $query) => $query->whereKeyNot($abaikanId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = $dasar.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
