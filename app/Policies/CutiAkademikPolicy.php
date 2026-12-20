<?php

namespace App\Policies;

use App\Models\CutiAkademik;
use App\Models\User;

class CutiAkademikPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isOperatorProdi() || $user->isMahasiswa();
    }

    public function view(User $user, CutiAkademik $cuti): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id !== null && $user->prodi_id === $cuti->mahasiswa?->prodi_id;
        }

        return $user->isMahasiswa() && $user->mahasiswa_id === $cuti->mahasiswa_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isMahasiswa();
    }

    public function setujui(User $user, CutiAkademik $cuti): bool
    {
        return $user->isAdminAkademik();
    }

    public function tolak(User $user, CutiAkademik $cuti): bool
    {
        return $user->isAdminAkademik();
    }

    public function aktifKembali(User $user, CutiAkademik $cuti): bool
    {
        return $user->isAdminAkademik();
    }

    public function batalkan(User $user, CutiAkademik $cuti): bool
    {
        if ($user->isAdminAkademik()) {
            return $cuti->bisaDibatalkan();
        }

        return $user->isMahasiswa()
            && $user->mahasiswa_id === $cuti->mahasiswa_id
            && $cuti->status === 'diajukan';
    }
}
