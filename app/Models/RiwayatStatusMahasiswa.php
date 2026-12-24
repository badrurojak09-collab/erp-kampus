<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatusMahasiswa extends Model
{
    protected $table = 'riwayat_status_mahasiswa';

    protected $fillable = [
        'mahasiswa_id',
        'status',
        'tanggal_mulai',
        'tanggal_selesai',
        'alasan',
        'nomor_sk',
        'lampiran',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getLabelStatusAttribute(): string
    {
        if ($this->status === 'pindahan') {
            return 'Pindahan';
        }

        return Mahasiswa::STATUS[$this->status] ?? $this->status;
    }
}
