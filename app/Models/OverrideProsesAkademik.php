<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OverrideProsesAkademik extends Model
{
    public const JENIS = [
        'krs' => 'Masa KRS',
        'nilai' => 'Masa Input Nilai',
    ];

    protected $table = 'override_proses_akademik';

    protected $fillable = [
        'jenis',
        'user_id',
        'mahasiswa_id',
        'kelas_id',
        'tahun_akademik_id',
        'alasan',
    ];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }
}
