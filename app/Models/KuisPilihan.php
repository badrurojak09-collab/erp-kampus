<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KuisPilihan extends Model
{
    use HasFactory;

    protected $table = 'kuis_pilihan';

    protected $fillable = [
        'soal_id',
        'teks',
        'benar',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'benar' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(KuisSoal::class, 'soal_id');
    }
}
