<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MbkmKonversi extends Model
{
    public const STATUS = [
        'diajukan' => 'Diajukan',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];

    protected $table = 'mbkm_konversi';

    protected $fillable = [
        'pendaftar_id', 'mata_kuliah_id', 'kelas_id', 'sks', 'nilai_angka',
        'nilai_huruf', 'status', 'disahkan_oleh_id', 'disahkan_at',
    ];

    protected function casts(): array
    {
        return [
            'sks' => 'integer',
            'nilai_angka' => 'float',
            'disahkan_at' => 'datetime',
        ];
    }

    public function pendaftar(): BelongsTo
    {
        return $this->belongsTo(MbkmPendaftar::class, 'pendaftar_id');
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function disahkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disahkan_oleh_id');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
