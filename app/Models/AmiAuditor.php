<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AmiAuditor extends Model
{
    protected $table = 'ami_auditor';

    protected $fillable = [
        'nama',
        'pegawai_id',
        'unit_kerja_id',
        'sertifikat',
        'is_ketua',
    ];

    protected function casts(): array
    {
        return [
            'is_ketua' => 'boolean',
        ];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(AmiTugas::class, 'auditor_id');
    }

    public function temuan(): HasMany
    {
        return $this->hasMany(AmiTemuan::class, 'auditor_id');
    }
}
