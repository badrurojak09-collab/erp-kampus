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

    public const STATUS = [
        'aktif' => 'Aktif',
        'blokir' => 'Diblokir',
        'nonaktif' => 'Nonaktif',
    ];

    protected $table = 'anggota_perpustakaan';

    protected $fillable = [
        'nomor_anggota',
        'tipe',
        'mahasiswa_id',
        'dosen_id',
        'pegawai_id',
        'aktif',
        'status',
        'tanggal_daftar',
        'masa_berlaku',
        'catatan',
        'diblokir_otomatis',
        'alasan_blokir',
        'diblokir_pada',
    ];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'tanggal_daftar' => 'date',
            'masa_berlaku' => 'date',
            'diblokir_otomatis' => 'boolean',
            'diblokir_pada' => 'datetime',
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

    public function reservasi(): HasMany
    {
        return $this->hasMany(ReservasiPerpustakaan::class, 'anggota_id');
    }

    public function pembayaranDenda(): HasMany
    {
        return $this->hasMany(PembayaranDendaPerpustakaan::class, 'anggota_id');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(NotifikasiPerpustakaan::class, 'anggota_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true)->where('status', 'aktif');
    }

    public function scopeDiblokir(Builder $query): Builder
    {
        return $query->where('status', 'blokir');
    }

    public function isDiblokir(): bool
    {
        return $this->status_efektif === 'blokir';
    }

    public function totalDendaBelumLunas(): float
    {
        return (float) $this->peminjaman()
            ->where('denda', '>', 0)
            ->where('denda_dibebaskan', false)
            ->get()
            ->sum(fn (Peminjaman $p) => $p->sisa_denda);
    }

    public function jumlahNotifikasiBelumDibaca(): int
    {
        return $this->notifikasi()->belumDibaca()->count();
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

    public function getUnitAttribute(): string
    {
        return $this->mahasiswa?->prodi?->nama
            ?? $this->dosen?->prodi?->nama
            ?? $this->pegawai?->unitKerja?->nama
            ?? '-';
    }

    public function getLabelTipeAttribute(): string
    {
        return self::TIPE[$this->tipe] ?? $this->tipe;
    }

    public function getStatusEfektifAttribute(): string
    {
        if (! empty($this->status)) {
            return (string) $this->status;
        }

        return $this->aktif ? 'aktif' : 'nonaktif';
    }

    public function getLabelStatusAttribute(): string
    {
        return self::STATUS[$this->status_efektif] ?? ucfirst($this->status_efektif);
    }

    public function isKadaluarsa(): bool
    {
        return $this->masa_berlaku !== null && $this->masa_berlaku->isBefore(today());
    }
}
