<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PresensiPercobaan extends Model
{
    use HasFactory;

    protected $table = 'presensi_percobaan';

    protected $fillable = [
        'sesi_id',
        'mahasiswa_id',
        'jumlah_salah',
        'terkunci',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_salah' => 'integer',
            'terkunci' => 'boolean',
        ];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(PresensiSesi::class, 'sesi_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }
}
