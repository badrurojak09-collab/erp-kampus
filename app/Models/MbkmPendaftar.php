<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MbkmPendaftar extends Model
{
    public const STATUS = [
        'diajukan' => 'Diajukan',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
        'batal' => 'Batal',
    ];

    protected $table = 'mbkm_pendaftar';

    protected $fillable = [
        'program_id', 'mahasiswa_id', 'tanggal_daftar', 'status', 'catatan',
        'dosen_pembimbing_id', 'token_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_daftar' => 'date',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(MbkmProgram::class, 'program_id');
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function dosenPembimbing(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_pembimbing_id');
    }

    public function aktivitas(): HasMany
    {
        return $this->hasMany(MbkmAktivitas::class, 'pendaftar_id')->orderByDesc('tanggal')->orderByDesc('id');
    }

    public function konversi(): HasMany
    {
        return $this->hasMany(MbkmKonversi::class, 'pendaftar_id');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
