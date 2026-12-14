<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public const LABEL_PERAN = [
        'super_admin' => 'Super Admin',
        'admin_akademik' => 'Admin Akademik',
        'operator_prodi' => 'Operator Prodi',
        'dosen' => 'Dosen',
        'mahasiswa' => 'Mahasiswa',
    ];

    public function getLabelPeranAttribute(): string
    {
        $peran = $this->getRoleNames()->first();

        return self::LABEL_PERAN[$peran] ?? ($peran ?? '-');
    }

    public function bisaMelihatMasterData(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin_akademik', 'operator_prodi']);
    }

    public function bisaMengubahMasterData(): bool
    {
        return $this->hasAnyRole(['super_admin', 'admin_akademik']);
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
