<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KuisPercobaan extends Model
{
    use HasFactory;

    protected $table = 'kuis_percobaan';

    protected $fillable = [
        'kuis_id',
        'mahasiswa_id',
        'mulai_at',
        'batas_at',
        'selesai_at',
        'urutan_soal',
        'urutan_pilihan',
        'nilai',
        'lulus',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'mulai_at' => 'datetime',
            'batas_at' => 'datetime',
            'selesai_at' => 'datetime',
            'urutan_soal' => 'array',
            'urutan_pilihan' => 'array',
            'nilai' => 'decimal:1',
            'lulus' => 'boolean',
        ];
    }

    public const STATUS = [
        'sedang' => 'Sedang',
        'selesai' => 'Selesai',
        'waktu_habis' => 'Waktu Habis',
    ];

    public function kuis(): BelongsTo
    {
        return $this->belongsTo(Kuis::class);
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(KuisJawaban::class, 'percobaan_id');
    }

    public function selesai(): bool
    {
        return $this->selesai_at !== null;
    }

    public function waktuHabis(): bool
    {
        return now()->gte($this->batas_at);
    }
}
