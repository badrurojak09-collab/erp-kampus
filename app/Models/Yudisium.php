<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Yudisium extends Model
{
    public const STATUS = [
        'diajukan' => 'Diajukan',
        'validasi' => 'Validasi',
        'siap' => 'Siap',
        'lulus_yudisium' => 'Lulus Yudisium',
        'ditolak' => 'Ditolak',
    ];

    protected $table = 'yudisium';

    protected $fillable = [
        'mahasiswa_id', 'tahun_akademik_id', 'periode', 'tanggal_daftar', 'tanggal_yudisium',
        'status', 'ipk', 'total_sks', 'catatan', 'diproses_oleh_id',
        'nomor_ijazah', 'tanggal_ijazah', 'gelar', 'nomor_sk', 'file_syarat', 'token_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_daftar' => 'date',
            'tanggal_yudisium' => 'date',
            'tanggal_ijazah' => 'date',
            'ipk' => 'decimal:2',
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

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh_id');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
