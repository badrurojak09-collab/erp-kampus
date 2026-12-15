<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JenisTagihan extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const KATEGORI = [
        'spp' => 'SPP / UKT',
        'uang_gedung' => 'Uang Gedung',
        'praktikum' => 'Praktikum',
        'sks' => 'Biaya SKS',
        'wisuda' => 'Wisuda',
        'denda' => 'Denda',
        'lainnya' => 'Lainnya',
    ];

    protected $table = 'jenis_tagihan';

    protected $fillable = [
        'kode',
        'nama',
        'kategori',
        'denda_persen',
        'denda_nominal',
    ];

    protected function casts(): array
    {
        return [
            'denda_persen' => 'decimal:2',
            'denda_nominal' => 'decimal:2',
        ];
    }

    public function tarif(): HasMany
    {
        return $this->hasMany(TarifTagihan::class);
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class);
    }

    public function getLabelKategoriAttribute(): string
    {
        return self::KATEGORI[$this->kategori] ?? $this->kategori;
    }
}
