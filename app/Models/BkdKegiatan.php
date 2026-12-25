<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BkdKegiatan extends Model
{
    use SoftDeletes;

    public const JENIS = [
        'penelitian' => 'Penelitian',
        'pengabdian' => 'Pengabdian',
        'penunjang' => 'Penunjang',
    ];

    protected $table = 'bkd_kegiatan';

    protected $fillable = [
        'dosen_id',
        'tahun_akademik_id',
        'jenis',
        'judul',
        'peran',
        'keterangan',
        'jumlah_sks',
        'file_bukti',
        'file_bukti_drive_id',
        'file_bukti_penyimpanan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_sks' => 'decimal:2',
        ];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function scopeTahunAkademik(Builder $query, ?int $tahunAkademikId): Builder
    {
        return $query->when($tahunAkademikId !== null, fn (Builder $q) => $q->where('tahun_akademik_id', $tahunAkademikId));
    }

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function getBuktiUrlAttribute(): ?string
    {
        return $this->file_bukti ? asset('uploads/'.$this->file_bukti) : null;
    }
}
