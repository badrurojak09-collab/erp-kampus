<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SuratRevisi extends Model
{
    protected $table = 'surat_revisi';

    protected $fillable = [
        'surat_id',
        'versi',
        'user_id',
        'perubahan',
        'data_sebelum',
        'data_sesudah',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'versi' => 'integer',
            'perubahan' => 'array',
            'data_sebelum' => 'array',
            'data_sesudah' => 'array',
        ];
    }

    public function surat(): BelongsTo
    {
        return $this->belongsTo(Surat::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
