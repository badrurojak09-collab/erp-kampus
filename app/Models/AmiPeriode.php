<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AmiPeriode extends Model
{
    public const STATUS = [
        'direncanakan' => 'Direncanakan',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
    ];

    protected $table = 'ami_periode';

    protected $fillable = [
        'nama',
        'tahun_akademik_id',
        'tahun',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'lingkup',
        'prodi_ids',
        'unit_ids',
        'standar_ids',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'prodi_ids' => 'array',
            'unit_ids' => 'array',
            'standar_ids' => 'array',
        ];
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(AmiTugas::class, 'periode_id')->orderBy('tanggal')->orderBy('id');
    }

    public function instrumen(): HasMany
    {
        return $this->hasMany(AmiInstrumen::class, 'periode_id')->orderBy('id');
    }

    public function temuan(): HasMany
    {
        return $this->hasMany(AmiTemuan::class, 'periode_id')->orderByDesc('tanggal')->orderByDesc('id');
    }

    public function getLabelStatusAttribute(): string
    {
        return MasterMutu::label('status_ami', $this->status, self::STATUS);
    }

    /**
     * Skor kesesuaian instrumen dalam persen (0-100).
     */
    public function getSkorKesesuaianAttribute(): float
    {
        $items = $this->relationLoaded('instrumen') ? $this->instrumen : $this->instrumen()->get();

        $bobotDinilai = 0.0;
        $skor = 0.0;

        foreach ($items as $item) {
            $nilai = $item->nilai;

            if ($nilai === null) {
                continue;
            }

            $bobot = (float) $item->bobot;
            $bobotDinilai += $bobot;
            $skor += $bobot * $nilai;
        }

        return $bobotDinilai > 0 ? round($skor / $bobotDinilai * 100, 1) : 0.0;
    }
}
