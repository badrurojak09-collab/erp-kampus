<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Beasiswa extends Model
{
    use HasFactory;

    public const JENIS_POTONGAN = [
        'persen' => 'Persen',
        'nominal' => 'Nominal',
    ];

    protected $table = 'beasiswa';

    protected $fillable = [
        'nama',
        'jenis_potongan',
        'nilai',
        'tahun_akademik_id',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'decimal:2',
            'is_aktif' => 'boolean',
        ];
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function mahasiswa(): BelongsToMany
    {
        return $this->belongsToMany(Mahasiswa::class, 'beasiswa_mahasiswa')->withTimestamps();
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class);
    }

    public function hitungPotongan(float $nominal): float
    {
        $potongan = $this->jenis_potongan === 'persen'
            ? $nominal * ((float) $this->nilai / 100)
            : (float) $this->nilai;

        return round(min($potongan, $nominal), 2);
    }
}
