<?php

namespace App\Policies;

use App\Models\MbkmPendaftar;
use App\Models\User;

class MbkmPendaftarPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isDosen() || $user->isMahasiswa();
    }

    public function view(User $user, MbkmPendaftar $pendaftar): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        if ($user->isDosen()) {
            return $user->dosen_id !== null && (int) $user->dosen_id === (int) $pendaftar->dosen_pembimbing_id;
        }

        return $user->isMahasiswa()
            && $user->mahasiswa_id !== null
            && (int) $user->mahasiswa_id === (int) $pendaftar->mahasiswa_id;
    }

    public function create(User $user): bool
    {
        return $user->isMahasiswa();
    }

    public function kelola(User $user, MbkmPendaftar $pendaftar): bool
    {
        return $user->isAdminAkademik();
    }

    public function isiAktivitas(User $user, MbkmPendaftar $pendaftar): bool
    {
        return $user->isMahasiswa()
            && $user->mahasiswa_id !== null
            && (int) $user->mahasiswa_id === (int) $pendaftar->mahasiswa_id;
    }

    public function bimbing(User $user, MbkmPendaftar $pendaftar): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        return $user->isDosen()
            && $user->dosen_id !== null
            && (int) $user->dosen_id === (int) $pendaftar->dosen_pembimbing_id;
    }
}
