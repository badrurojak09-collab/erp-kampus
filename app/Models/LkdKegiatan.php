<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LkdKegiatan extends Model
{
    use SoftDeletes;

    public const JENIS = [
        'pendidikan' => 'Pendidikan',
        'penelitian' => 'Penelitian',
        'pengabdian' => 'Pengabdian',
        'penunjang' => 'Penunjang',
    ];

    public const STATUS = [
        'belum' => 'Belum diverifikasi',
        'memenuhi' => 'Memenuhi',
        'tidak_memenuhi' => 'Tidak Memenuhi',
    ];

    protected $table = 'lkd_kegiatan';

    protected $attributes = [
        'jumlah_sks' => 0,
        'status_verifikasi' => 'belum',
    ];

    protected $fillable = [
        'dosen_id',
        'tahun_akademik_id',
        'jenis',
        'judul',
        'peran',
        'keterangan',
        'jumlah_sks',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_sks' => 'decimal:2',
            'diverifikasi_pada' => 'datetime',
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

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function scopeTahunAkademik(Builder $query, ?int $tahunAkademikId): Builder
    {
        return $query->when($tahunAkademikId !== null, fn (Builder $q) => $q->where('tahun_akademik_id', $tahunAkademikId));
    }

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status_verifikasi] ?? $this->status_verifikasi;
    }
}
