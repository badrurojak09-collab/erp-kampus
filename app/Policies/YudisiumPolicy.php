<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Yudisium;

class YudisiumPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isOperatorProdi() || $user->isMahasiswa();
    }

    public function view(User $user, Yudisium $yudisium): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id !== null && $user->prodi_id === $yudisium->mahasiswa?->prodi_id;
        }

        return $user->isMahasiswa() && $user->mahasiswa_id === $yudisium->mahasiswa_id;
    }

    public function create(User $user): bool
    {
        return $user->isMahasiswa();
    }

    public function kelola(User $user, Yudisium $yudisium): bool
    {
        return $user->isAdminAkademik();
    }

    public function validasiMassal(User $user): bool
    {
        return $user->isAdminAkademik();
    }

    public function cetak(User $user, Yudisium $yudisium): bool
    {
        return $this->view($user, $yudisium);
    }
}
