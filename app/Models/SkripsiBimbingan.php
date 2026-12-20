<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkripsiBimbingan extends Model
{
    public const STATUS = [
        'menunggu' => 'Menunggu',
        'disetujui' => 'Disetujui',
        'revisi' => 'Revisi',
    ];

    protected $table = 'skripsi_bimbingan';

    protected $fillable = [
        'skripsi_id', 'dosen_id', 'tanggal', 'bab_topik',
        'catatan_mahasiswa', 'file_konsultasi', 'catatan_dosen', 'status',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function skripsi(): BelongsTo
    {
        return $this->belongsTo(Skripsi::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
