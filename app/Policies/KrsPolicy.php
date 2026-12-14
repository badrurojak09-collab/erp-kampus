<?php

namespace App\Policies;

use App\Models\Krs;
use App\Models\User;

class KrsPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isOperatorProdi() || $user->isDosen();
    }

    public function view(User $user, Krs $krs): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id === $krs->mahasiswa?->prodi_id;
        }

        if ($user->isDosen()) {
            return $user->dosen_id !== null
                && $user->dosen_id === $krs->mahasiswa?->dosen_wali_id;
        }

        return $user->isMahasiswa() && $user->mahasiswa_id === $krs->mahasiswa_id;
    }

    public function update(User $user, Krs $krs): bool
    {
        return $user->isMahasiswa()
            && $user->mahasiswa_id === $krs->mahasiswa_id
            && $krs->bisaDiubah();
    }

    public function ajukan(User $user, Krs $krs): bool
    {
        return $this->update($user, $krs);
    }

    public function setujui(User $user, Krs $krs): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        return $user->isDosen()
            && $user->dosen_id !== null
            && $user->dosen_id === $krs->mahasiswa?->dosen_wali_id;
    }
}
