<?php

namespace App\Policies;

use App\Models\Cuti;
use App\Models\User;

class CutiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminSdm() || $user->isOperatorProdi() || $user->isDosen();
    }

    public function view(User $user, Cuti $cuti): bool
    {
        if ($user->isAdminSdm()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id !== null && $user->prodi_id === $cuti->pegawai?->prodi_id;
        }

        return $user->isDosen() && $user->pegawai_id !== null && $user->pegawai_id === $cuti->pegawai_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdminSdm() || ($user->isDosen() && $user->pegawai_id !== null);
    }

    public function setujui(User $user, Cuti $cuti): bool
    {
        return $user->isAdminSdm();
    }

    public function tolak(User $user, Cuti $cuti): bool
    {
        return $user->isAdminSdm();
    }
}
