<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KuisSoal extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'kuis_soal';

    protected $fillable = [
        'kuis_id',
        'jenis',
        'pertanyaan',
        'bobot',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'bobot' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public const JENIS = [
        'pg' => 'Pilihan Ganda',
        'isian' => 'Isian Singkat',
    ];

    public function kuis(): BelongsTo
    {
        return $this->belongsTo(Kuis::class);
    }

    public function pilihan(): HasMany
    {
        return $this->hasMany(KuisPilihan::class, 'soal_id')->orderBy('urutan')->orderBy('id');
    }

    public function jawabanBenar(): array
    {
        if ($this->jenis === 'pg') {
            return $this->pilihan->where('benar', true)->pluck('id')->all();
        }

        return [];
    }

    public function jawabanIsianBenar(): array
    {
        if ($this->jenis !== 'isian') {
            return [];
        }

        return $this->pilihan->pluck('teks')->all();
    }
}
