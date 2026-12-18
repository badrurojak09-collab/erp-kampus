<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpmiTemplat extends Model
{
    public const JENIS = [
        'standar' => 'Standar Mutu + Indikator',
        'checklist' => 'Butir Checklist AMI',
        'borang' => 'Daftar Borang/LED',
        'master' => 'Master Data Acuan',
    ];

    protected $table = 'spmi_templat';

    protected $fillable = [
        'nama',
        'jenis',
        'versi',
        'tanggal_berlaku',
        'catatan_aturan',
        'sumber',
        'is_bawaan',
        'data',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_berlaku' => 'date',
            'is_bawaan' => 'boolean',
            'data' => 'array',
        ];
    }

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }
}
