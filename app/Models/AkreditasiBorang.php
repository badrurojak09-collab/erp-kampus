<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AkreditasiBorang extends Model
{
    public const JENIS = [
        'borang' => 'Borang',
        'led' => 'LED',
        'dokumen' => 'Dokumen Pendukung',
    ];

    protected $table = 'akreditasi_borang';

    protected $fillable = ['prodi_id', 'nama', 'jenis', 'file', 'keterangan'];

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function getUrlFileAttribute(): ?string
    {
        return $this->file ? asset('uploads/'.$this->file) : null;
    }
}
