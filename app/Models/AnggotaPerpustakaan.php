<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnggotaPerpustakaan extends Model
{
    use HasFactory;

    public const TIPE = [
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'pegawai' => 'Pegawai',
    ];

    protected $table = 'anggota_perpustakaan';

    protected $fillable = [
        'nomor_anggota',
        'tipe',
        'mahasiswa_id',
        'dosen_id',
        'pegawai_id',
        'aktif',
        'tanggal_daftar',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'tanggal_daftar' => 'date',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(Dosen::class);
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(Peminjaman::class, 'anggota_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Cari keanggotaan perpustakaan milik akun pengguna.
     */
    public static function untukPengguna(User $pengguna): ?self
    {
        $kandidat = [
            'mahasiswa' => $pengguna->mahasiswa_id,
            'dosen' => $pengguna->dosen_id,
            'pegawai' => $pengguna->pegawai_id,
        ];

        foreach ($kandidat as $tipe => $id) {
            if ($id === null) {
                continue;
            }

            $anggota = static::query()
                ->where('tipe', $tipe)
                ->where($tipe.'_id', $id)
                ->first();

            if ($anggota !== null) {
                return $anggota;
            }
        }

        return null;
    }

    public function getNamaAttribute(): string
    {
        return $this->mahasiswa?->nama
            ?? $this->dosen?->nama
            ?? $this->pegawai?->nama
            ?? '-';
    }

    public function getIdentitasAttribute(): string
    {
        return $this->mahasiswa?->nim
            ?? $this->dosen?->nidn
            ?? $this->pegawai?->nip
            ?? '-';
    }

    public function getLabelTipeAttribute(): string
    {
        return self::TIPE[$this->tipe] ?? $this->tipe;
    }
}
