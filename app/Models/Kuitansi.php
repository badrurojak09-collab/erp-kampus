<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kuitansi extends Model
{
    use HasFactory;

    protected $table = 'kuitansi';

    protected $fillable = [
        'pembayaran_id',
        'nomor',
        'tahun',
        'nomor_urut',
        'tanggal',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tahun' => 'integer',
            'nomor_urut' => 'integer',
        ];
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class);
    }
}
