<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevisiNilai extends Model
{
    public const STATUS = [
        'diajukan' => 'Menunggu persetujuan',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];

    protected $table = 'revisi_nilai';

    protected $fillable = [
        'nilai_id',
        'nilai_lama',
        'nilai_baru',
        'alasan',
        'diminta_oleh_id',
        'disetujui_oleh_id',
        'status',
        'catatan',
        'diproses_at',
    ];

    protected function casts(): array
    {
        return [
            'nilai_lama' => 'float',
            'nilai_baru' => 'float',
            'diproses_at' => 'datetime',
        ];
    }

    public function nilai(): BelongsTo
    {
        return $this->belongsTo(Nilai::class);
    }

    public function peminta(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diminta_oleh_id');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh_id');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
