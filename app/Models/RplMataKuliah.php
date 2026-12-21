<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RplMataKuliah extends Model
{
    public const REKOMENDASI = [
        'lulus' => 'Lulus',
        'tidak_lulus' => 'Tidak Lulus',
    ];

    protected $table = 'rpl_mata_kuliah';

    protected $fillable = [
        'pengajuan_id', 'mata_kuliah_id', 'sks', 'nilai_angka', 'nilai_huruf',
        'dasar_usulan', 'asesor_id', 'rekomendasi', 'catatan', 'file_bukti',
    ];

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
            'nilai_angka' => 'float',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(RplPengajuan::class, 'pengajuan_id');
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function asesor(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'asesor_id');
    }

    public function getLabelRekomendasiAttribute(): string
    {
        return $this->rekomendasi ? (self::REKOMENDASI[$this->rekomendasi] ?? $this->rekomendasi) : '-';
    }
}
