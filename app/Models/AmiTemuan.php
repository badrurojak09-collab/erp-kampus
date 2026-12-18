<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AmiTemuan extends Model
{
    public const KATEGORI = [
        'mayor' => 'Mayor',
        'minor' => 'Minor',
        'observasi' => 'Observasi',
    ];

    public const STATUS = [
        'terbuka' => 'Terbuka',
        'dalam_perbaikan' => 'Dalam Perbaikan',
        'selesai' => 'Selesai',
    ];

    protected $table = 'ami_temuan';

    protected $fillable = [
        'periode_id',
        'instrumen_id',
        'uraian',
        'kategori',
        'standar_id',
        'unit_kerja_id',
        'prodi_id',
        'auditor_id',
        'tanggal',
        'status',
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

    public function instrumen(): BelongsTo
    {
        return $this->belongsTo(AmiInstrumen::class, 'instrumen_id');
    }

    public function standar(): BelongsTo
    {
        return $this->belongsTo(SpmiStandar::class, 'standar_id');
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function auditor(): BelongsTo
    {
        return $this->belongsTo(AmiAuditor::class, 'auditor_id');
    }

    public function tindakan(): HasMany
    {
        return $this->hasMany(AmiTindakanKoreksi::class, 'temuan_id')->orderBy('id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(AmiTemuanRiwayat::class, 'temuan_id')->orderByDesc('id');
    }

    public function getLabelKategoriAttribute(): string
    {
        return self::KATEGORI[$this->kategori] ?? $this->kategori;
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
