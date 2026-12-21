<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BlokAkademik extends Model
{
    protected $table = 'blok_akademik';

    protected $fillable = [
        'nama', 'tahun_akademik_id', 'urutan', 'tanggal_mulai', 'tanggal_selesai',
        'tanggal_krs_mulai', 'tanggal_krs_selesai', 'tanggal_nilai_selesai',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tanggal_krs_mulai' => 'datetime',
            'tanggal_krs_selesai' => 'datetime',
            'tanggal_nilai_selesai' => 'date',
        ];
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function mahasiswa(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'blok_akademik_id');
    }
}
