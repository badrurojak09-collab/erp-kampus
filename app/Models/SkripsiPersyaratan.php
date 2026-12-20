<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkripsiPersyaratan extends Model
{
    protected $table = 'skripsi_persyaratan';

    protected $fillable = ['skripsi_id', 'nama', 'terpenuhi', 'file', 'dicentang_oleh_id', 'dicentang_at'];

    protected function casts(): array
    {
        return [
            'terpenuhi' => 'boolean',
            'dicentang_at' => 'datetime',
        ];
    }

    public function skripsi(): BelongsTo
    {
        return $this->belongsTo(Skripsi::class);
    }
}
