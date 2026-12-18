<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AmiTindakanKoreksi extends Model
{
    public const STATUS_VERIFIKASI = [
        'menunggu' => 'Menunggu Verifikasi',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
    ];

    protected $table = 'ami_tindakan_koreksi';

    protected $fillable = [
        'temuan_id',
        'tindakan',
        'penanggung_jawab',
        'tenggat',
        'catatan_pelaksana',
        'status_verifikasi',
        'catatan_verifikasi',
        'diverifikasi_oleh_id',
        'diverifikasi_at',
    ];

    protected function casts(): array
    {
        return [
            'tenggat' => 'date',
            'diverifikasi_at' => 'datetime',
        ];
    }

    public function temuan(): BelongsTo
    {
        return $this->belongsTo(AmiTemuan::class, 'temuan_id');
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh_id');
    }

    public function getLabelStatusVerifikasiAttribute(): string
    {
        return self::STATUS_VERIFIKASI[$this->status_verifikasi] ?? $this->status_verifikasi;
    }
}
