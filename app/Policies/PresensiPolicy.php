<?php

namespace App\Policies;

use App\Models\PresensiPegawai;
use App\Models\User;

class PresensiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminSdm() || $user->isOperatorProdi() || $user->isDosen();
    }

    public function view(User $user, PresensiPegawai $presensi): bool
    {
        if ($user->isAdminSdm()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id !== null && $user->prodi_id === $presensi->pegawai?->prodi_id;
        }

        return $user->isDosen() && $user->pegawai_id !== null && $user->pegawai_id === $presensi->pegawai_id;
    }

    public function kelola(User $user): bool
    {
        return $user->isAdminSdm();
    }
}
