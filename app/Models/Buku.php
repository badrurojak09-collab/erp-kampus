<?php

namespace App\Models;

use App\Models\Concerns\PunyaPencarian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
        'kategori',
        'jumlah_salinan',
        'salinan_tersedia',
        'sinopsis',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'jumlah_salinan' => 'integer',
            'salinan_tersedia' => 'integer',
        ];
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }

    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('salinan_tersedia', '>', 0);
    }

    public function getSedangDipinjamAttribute(): int
    {
        return max(0, $this->jumlah_salinan - $this->salinan_tersedia);
    }
}
