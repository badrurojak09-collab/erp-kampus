<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KuisJawaban extends Model
{
    use HasFactory;

    protected $table = 'kuis_jawaban';

    protected $fillable = [
        'percobaan_id',
        'soal_id',
        'pilihan_id',
        'jawaban',
        'benar',
        'dijawab_at',
    ];

    protected function casts(): array
    {
        return [
            'benar' => 'boolean',
            'dijawab_at' => 'datetime',
        ];
    }

    public function percobaan(): BelongsTo
    {
        return $this->belongsTo(KuisPercobaan::class, 'percobaan_id');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(KuisSoal::class, 'soal_id');
    }

    public function pilihan(): BelongsTo
    {
        return $this->belongsTo(KuisPilihan::class, 'pilihan_id');
    }
}
