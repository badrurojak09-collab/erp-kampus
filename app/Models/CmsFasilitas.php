<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CmsFasilitas extends Model
{
    protected $table = 'cms_fasilitas';

    protected $fillable = [
        'nama',
        'kategori',
        'deskripsi',
        'gambar',
        'urutan',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'is_aktif' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_aktif', true)->orderBy('urutan')->orderBy('id');
    }

    public function getGambarUrlAttribute(): ?string
    {
        return $this->gambar ? asset('uploads/'.$this->gambar) : null;
    }
}
