<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Hash;

class PresensiSesi extends Model
{
    use HasFactory;

    protected $table = 'presensi_sesi';

    protected $fillable = [
        'kelas_id',
        'pertemuan',
        'kode_hash',
        'batas_at',
        'status',
        'dibuka_oleh_id',
        'dibuka_at',
        'ditutup_at',
    ];

    protected function casts(): array
    {
        return [
            'pertemuan' => 'integer',
            'batas_at' => 'datetime',
            'dibuka_at' => 'datetime',
            'ditutup_at' => 'datetime',
        ];
    }

    public const STATUS = [
        'buka' => 'Buka',
        'tutup' => 'Tutup',
    ];

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function pembuka(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuka_oleh_id');
    }

    public function percobaan(): HasMany
    {
        return $this->hasMany(PresensiPercobaan::class, 'sesi_id');
    }

    public function buka(): bool
    {
        return $this->status === 'buka';
    }

    public function kedaluwarsa(): bool
    {
        return $this->batas_at !== null && now()->gt($this->batas_at);
    }

    public function cekKode(string $kode): bool
    {
        return Hash::check($kode, $this->kode_hash);
    }

    public static function buatKodeHash(string $kode): string
    {
        return Hash::make($kode);
    }
}
