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
        'jenis_jawaban',
        'checklist_butir_id',
        'dasar_hukum',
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

    /**
     * @return array<string, string>
     */
    public static function opsiJawaban(): array
    {
        return MasterMutu::opsi('jawaban_ami', self::JAWABAN);
    }

    public function getLabelJawabanAttribute(): string
    {
        return $this->jawaban ? MasterMutu::label('jawaban_ami', $this->jawaban, self::JAWABAN) : 'Belum Diisi';
    }

    /**
     * Nilai kesesuaian dari master jawaban atau fallback bawaan.
     * Jawaban tidak berlaku atau kosong tidak dihitung.
     */
    public function getNilaiAttribute(): ?float
    {
        $nilaiMaster = MasterMutu::nilai('jawaban_ami', $this->jawaban);

        if ($nilaiMaster !== null) {
            return $nilaiMaster;
        }

        return match ($this->jawaban) {
            'sesuai' => 1.0,
            'sebagian' => 0.5,
            'tidak_sesuai' => 0.0,
            default => null,
        };
    }
}
