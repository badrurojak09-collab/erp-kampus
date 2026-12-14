<?php

namespace App\Policies;

use App\Models\Mahasiswa;
use App\Models\User;

class MahasiswaPolicy
{
    public function viewAkademik(User $user, Mahasiswa $mahasiswa): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id === $mahasiswa->prodi_id;
        }

        if ($user->isDosen()) {
            return $user->dosen_id !== null
                && $user->dosen_id === $mahasiswa->dosen_wali_id;
        }

        return $user->isMahasiswa() && $user->mahasiswa_id === $mahasiswa->id;
    }
}
