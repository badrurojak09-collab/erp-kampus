<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmiInstrumen extends Model
{
    public const JAWABAN = [
        'sesuai' => 'Sesuai',
        'sebagian' => 'Sebagian Sesuai',
        'tidak_sesuai' => 'Tidak Sesuai',
        'tidak_berlaku' => 'Tidak Berlaku',
    ];

    protected $table = 'ami_instrumen';

    protected $fillable = [
        'periode_id',
        'standar_id',
        'indikator_id',
        'unit_kerja_id',
        'prodi_id',
        'pertanyaan',
        'bobot',
        'jawaban',
        'temuan',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'bobot' => 'decimal:2',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(AmiPeriode::class, 'periode_id');
    }

    public function standar(): BelongsTo
    {
        return $this->belongsTo(SpmiStandar::class, 'standar_id');
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(SpmiStandarIndikator::class, 'indikator_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function getLabelJawabanAttribute(): string
    {
        return $this->jawaban ? (self::JAWABAN[$this->jawaban] ?? $this->jawaban) : 'Belum Diisi';
    }

    /**
     * Nilai kesesuaian: sesuai = 1, sebagian = 0,5, tidak sesuai = 0.
     * Jawaban tidak berlaku atau kosong tidak dihitung.
     */
    public function getNilaiAttribute(): ?float
    {
        return match ($this->jawaban) {
            'sesuai' => 1.0,
            'sebagian' => 0.5,
            'tidak_sesuai' => 0.0,
            default => null,
        };
    }
}
