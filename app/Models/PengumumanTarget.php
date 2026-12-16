<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengumumanTarget extends Model
{
    public $timestamps = false;

    protected $table = 'pengumuman_target';

    protected $fillable = [
        'pengumuman_id',
        'jenis',
        'target_id',
        'peran',
    ];

    public function pengumuman(): BelongsTo
    {
        return $this->belongsTo(Pengumuman::class);
    }
}
