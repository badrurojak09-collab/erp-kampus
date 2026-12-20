<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WisudaPeserta extends Model
{
    public const STATUS = [
        'terdaftar' => 'Terdaftar',
        'lunas' => 'Lunas',
        'hadir' => 'Hadir',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected $table = 'wisuda_peserta';

    protected $fillable = ['wisuda_id', 'mahasiswa_id', 'tanggal_daftar', 'status', 'jumlah_tamu', 'catatan'];

    protected function casts(): array
    {
        return [
            'tanggal_daftar' => 'date',
            'jumlah_tamu' => 'integer',
        ];
    }

    public function wisuda(): BelongsTo
    {
        return $this->belongsTo(Wisuda::class);
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
