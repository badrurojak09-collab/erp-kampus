<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmiChecklistButir extends Model
{
    public const JENIS_JAWABAN = [
        'pilihan' => 'Pilihan dari master jawaban',
        'skala' => 'Skala angka',
        'angka' => 'Angka',
        'teks' => 'Teks',
    ];

    protected $table = 'ami_checklist_butir';

    protected $fillable = [
        'periode_id',
        'standar_id',
        'indikator_id',
        'kode',
        'pertanyaan',
        'jenis_jawaban',
        'jawaban_master_id',
        'skala_min',
        'skala_max',
        'satuan',
        'bobot',
        'wajib_bukti',
        'urutan',
        'is_aktif',
        'dasar_hukum',
    ];

    protected function casts(): array
    {
        return [
            'skala_min' => 'integer',
            'skala_max' => 'integer',
            'bobot' => 'decimal:2',
            'wajib_bukti' => 'boolean',
            'urutan' => 'integer',
            'is_aktif' => 'boolean',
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

    public function jawabanMaster(): BelongsTo
    {
        return $this->belongsTo(MasterMutu::class, 'jawaban_master_id');
    }

    public function getLabelJenisJawabanAttribute(): string
    {
        return self::JENIS_JAWABAN[$this->jenis_jawaban] ?? $this->jenis_jawaban;
    }
}
