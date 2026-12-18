<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmiTugas extends Model
{
    public const STATUS = [
        'dijadwalkan' => 'Dijadwalkan',
        'berlangsung' => 'Berlangsung',
        'selesai' => 'Selesai',
    ];

    protected $table = 'ami_tugas';

    protected $fillable = [
        'periode_id',
        'auditor_id',
        'unit_kerja_id',
        'prodi_id',
        'tanggal',
        'ruang',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(AmiPeriode::class, 'periode_id');
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(AmiAuditor::class, 'auditor_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function getLabelStatusAttribute(): string
    {
        return MasterMutu::label('status_tugas', $this->status, self::STATUS);
    }
}
