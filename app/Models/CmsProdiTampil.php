<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsProdiTampil extends Model
{
    protected $table = 'cms_prodi_tampil';

    protected $fillable = [
        'prodi_id',
        'is_tampil',
        'is_unggulan',
        'deskripsi_singkat',
        'gambar',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'is_tampil' => 'boolean',
            'is_unggulan' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function getGambarUrlAttribute(): ?string
    {
        return $this->gambar ? asset('uploads/'.$this->gambar) : null;
    }
}
