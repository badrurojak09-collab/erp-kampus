<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CekKemiripan extends Model
{
    use HasFactory;

    protected $table = 'cek_kemiripan';

    protected $fillable = [
        'jenis_dokumen',
        'dokumen_id',
        'isi_teks',
        'jumlah_kata',
        'status_ekstraksi',
        'pesan_galat',
        'persentase',
        'jumlah_kata_mirip',
        'sumber',
        'dibuat_oleh_id',
    ];

    protected function casts(): array
    {
        return [
            'sumber' => 'array',
            'persentase' => 'float',
            'jumlah_kata' => 'integer',
            'jumlah_kata_mirip' => 'integer',
        ];
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh_id');
    }
}
