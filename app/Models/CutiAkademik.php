<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CutiAkademik extends Model
{
    public const STATUS = [
        'diajukan' => 'Diajukan',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
        'selesai' => 'Aktif Kembali',
    ];

    protected $table = 'cuti_akademik';

    protected $fillable = [
        'mahasiswa_id',
        'tahun_akademik_id',
        'semester',
        'tanggal_mulai',
        'tanggal_selesai',
        'alasan',
        'nomor_sk',
        'lampiran',
        'lampiran_drive_id',
        'lampiran_drive_url',
        'status',
        'diajukan_oleh_id',
        'diproses_oleh_id',
        'diproses_at',
        'alasan_penolakan',
        'aktif_kembali_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'diproses_at' => 'datetime',
            'aktif_kembali_at' => 'datetime',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function tahunAkademik(): BelongsTo
    {
        return $this->belongsTo(TahunAkademik::class);
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh_id');
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh_id');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /**
     * Cuti yang masih dianggap aktif (menunggu atau sudah disetujui).
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->whereIn('status', ['diajukan', 'disetujui']);
    }

    public function bisaDibatalkan(): bool
    {
        return in_array($this->status, ['diajukan', 'disetujui'], true);
    }
}
