<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TarifTagihan extends Model
{
    use HasFactory;

    protected $table = 'tarif_tagihan';

    protected $fillable = [
        'jenis_tagihan_id',
        'prodi_id',
        'angkatan',
        'mahasiswa_id',
        'nominal',
    ];

    protected function casts(): array
    {
        return [
            'angkatan' => 'integer',
            'nominal' => 'decimal:2',
        ];
    }

    public function jenisTagihan(): BelongsTo
    {
        return $this->belongsTo(JenisTagihan::class);
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }
}
