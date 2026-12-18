<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Krs extends Model
{
    use HasFactory;

    public const STATUS = [
        'draf' => 'Draf',
        'diajukan' => 'Diajukan',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];

    protected $table = 'krs';

    protected $fillable = [
        'feeder_id',
        'mahasiswa_id',
        'tahun_akademik_id',
        'status',
        'alasan_penolakan',
        'diajukan_at',
        'disetujui_at',
        'disetujui_oleh_id',
    ];

    protected function casts(): array
    {
        return [
            'diajukan_at' => 'datetime',
            'disetujui_at' => 'datetime',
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

    public function items(): HasMany
    {
        return $this->hasMany(KrsItem::class);
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh_id');
    }

    public function getTotalSksAttribute(): int
    {
        return (int) $this->items->sum('sks');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function bisaDiubah(): bool
    {
        return in_array($this->status, ['draf', 'ditolak'], true);
    }
}
