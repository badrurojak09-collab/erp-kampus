<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RplPengajuan extends Model
{
    public const STATUS = [
        'diajukan' => 'Diajukan',
        'verifikasi' => 'Verifikasi',
        'dinilai' => 'Dinilai',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];

    protected $table = 'rpl_pengajuan';

    protected $fillable = [
        'mahasiswa_id', 'tanggal_pengajuan', 'status', 'catatan',
        'diproses_oleh_id', 'token_verifikasi',
    ];

    protected function casts(): array
    {
        return ['tanggal_pengajuan' => 'date'];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function diprosesOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh_id');
    }

    public function mataKuliah(): HasMany
    {
        return $this->hasMany(RplMataKuliah::class, 'pengajuan_id');
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }
}
