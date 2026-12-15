<?php

namespace App\Policies;

use App\Models\Pegawai;
use App\Models\User;

class PegawaiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminSdm() || $user->isOperatorProdi();
    }

    public function view(User $user, Pegawai $pegawai): bool
    {
        if ($user->isAdminSdm()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id !== null && $user->prodi_id === $pegawai->prodi_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdminSdm();
    }

    public function update(User $user): bool
    {
        return $user->isAdminSdm();
    }

    public function delete(User $user): bool
    {
        return $user->isAdminSdm();
    }
}
