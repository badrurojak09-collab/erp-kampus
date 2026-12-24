<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PindahanKonversi extends Model
{
    public const STATUS = [
        'draft' => 'Draft',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];

    protected $table = 'pindahan_konversi';

    protected $attributes = [
        'status' => 'draft',
        'sks_diakui' => 0,
    ];

    protected $fillable = [
        'mahasiswa_pindahan_id',
        'mata_kuliah_asal',
        'kode_mk_asal',
        'sks_asal',
        'nilai_asal',
        'nilai_angka_asal',
        'mata_kuliah_id',
        'sks_diakui',
        'nilai_huruf',
        'nilai_angka',
        'keterangan',
        'status',
        'catatan_penolakan',
        'diputuskan_oleh',
        'diputuskan_at',
    ];

    protected function casts(): array
    {
        return [
            'sks_asal' => 'integer',
            'sks_diakui' => 'integer',
            'nilai_angka_asal' => 'decimal:2',
            'nilai_angka' => 'decimal:2',
            'diputuskan_at' => 'datetime',
        ];
    }

    public function pindahan(): BelongsTo
    {
        return $this->belongsTo(MahasiswaPindahan::class, 'mahasiswa_pindahan_id');
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diputuskan_oleh');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? (string) $this->status;
    }

    public function getTotalSksDiakuiAttribute(): int
    {
        return $this->status === 'disetujui' ? (int) $this->sks_diakui : 0;
    }
}
