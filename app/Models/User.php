<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'prodi_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public const LABEL_PERAN = [
        'super_admin' => 'Super Admin',
        'admin_akademik' => 'Admin Akademik',
        'admin_keuangan' => 'Admin Keuangan',
        'admin_sdm' => 'Admin SDM',
        'pustakawan' => 'Pustakawan',
        'admin_umum' => 'Admin Umum',
        'admin_pmb' => 'Admin PMB',
        'admin_spmi' => 'Admin SPMI & AMI',
        'operator_prodi' => 'Operator Prodi',
        'dosen' => 'Dosen',
        'mahasiswa' => 'Mahasiswa',
    ];

    public function getLabelPeranAttribute(): string
    {
        $peran = $this->getRoleNames()->first();

        return self::LABEL_PERAN[$peran] ?? ($peran ?? '-');
    }

    public function getMahasiswaIdAttribute(): ?int
    {
        return $this->mahasiswa?->id;
    }

    public function getDosenIdAttribute(): ?int
    {
        return $this->dosen?->id;
    }

    public function bisaMelihatMasterData(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin_akademik', 'operator_prodi']);
    }

    public function bisaMengubahMasterData(): bool
    {
        return $this->isAdminAkademik();
    }

    public function isAdminAkademik(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin_akademik']);
    }

    public function isAdminKeuangan(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin_keuangan']);
    }

    public function isAdminSdm(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin_sdm']);
    }

    public function isPustakawan(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin_akademik', 'pustakawan']);
    }

    public function isAdminUmum(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin_umum']);
    }

    public function isAdminPmb(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin_pmb']);
    }

    /**
     * Pengelola penuh modul SPMI & AMI.
     */
    public function isAdminSpmi(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin_spmi']);
    }

    /**
     * Staf internal yang boleh melihat halaman admin SPMI & AMI (read-only
     * untuk selain super admin dan admin SPMI).
     */
    public function isStafMutu(): bool
    {
        return $this->hasAnyRole([
            'super_admin',
            'admin_spmi',
            'admin_akademik',
            'admin_keuangan',
            'admin_sdm',
            'pustakawan',
            'admin_umum',
            'admin_pmb',
            'operator_prodi',
        ]);
    }

    /**
     * Prodi pengguna dari data induk yang terhubung.
     */
    public function prodiEfektifId(): ?int
    {
        return $this->prodi_id
            ?? $this->mahasiswa?->prodi_id
            ?? $this->dosen?->prodi_id
            ?? $this->pegawai?->prodi_id;
    }

    public function isOperatorProdi(): bool
    {
        return $this->hasRole('operator_prodi');
    }

    public function isDosen(): bool
    {
        return $this->hasRole('dosen');
    }

    public function isMahasiswa(): bool
    {
        return $this->hasRole('mahasiswa');
    }

    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    public function dosen(): HasOne
    {
        return $this->hasOne(Dosen::class);
    }

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class);
    }

    public function pegawai(): HasOne
    {
        return $this->hasOne(Pegawai::class);
    }

    public function getPegawaiIdAttribute(): ?int
    {
        return $this->pegawai?->id;
    }

    /**
     * Operator prodi hanya boleh menyentuh data prodi miliknya.
     */
    public function bolehAksesProdi(?int $prodiId): bool
    {
        if ($this->isAdminAkademik()) {
            return true;
        }

        return $this->isOperatorProdi()
            && $this->prodi_id !== null
            && $this->prodi_id === $prodiId;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
