<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kuis extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'kuis';

    protected $fillable = [
        'kelas_id',
        'judul',
        'petunjuk',
        'mulai_at',
        'selesai_at',
        'durasi_menit',
        'max_percobaan',
        'acak_soal',
        'acak_pilihan',
        'tampilkan_nilai',
        'nilai_lulus',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'mulai_at' => 'datetime',
            'selesai_at' => 'datetime',
            'durasi_menit' => 'integer',
            'max_percobaan' => 'integer',
            'acak_soal' => 'boolean',
            'acak_pilihan' => 'boolean',
            'tampilkan_nilai' => 'boolean',
            'nilai_lulus' => 'integer',
        ];
    }

    public const STATUS = [
        'draft' => 'Draft',
        'terbit' => 'Terbit',
    ];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(KuisSoal::class)->orderBy('urutan')->orderBy('id');
    }

    public function percobaan(): HasMany
    {
        return $this->hasMany(KuisPercobaan::class);
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function sedangDibuka(): bool
    {
        if ($this->status !== 'terbit') {
            return false;
        }

        $now = now();

        if ($this->mulai_at !== null && $now->lt($this->mulai_at)) {
            return false;
        }

        if ($this->selesai_at !== null && $now->gt($this->selesai_at)) {
            return false;
        }

        return true;
    }
}
