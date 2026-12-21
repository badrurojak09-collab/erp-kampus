<?php

namespace App\Policies;

use App\Models\RplPengajuan;
use App\Models\User;

class RplPengajuanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isDosen() || $user->isMahasiswa();
    }

    public function view(User $user, RplPengajuan $pengajuan): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        if ($user->isDosen()) {
            return $user->dosen_id !== null
                && $pengajuan->mataKuliah()->where('asesor_id', $user->dosen_id)->exists();
        }

        return $user->isMahasiswa()
            && $user->mahasiswa_id !== null
            && (int) $user->mahasiswa_id === (int) $pengajuan->mahasiswa_id;
    }

    public function create(User $user): bool
    {
        return $user->isMahasiswa();
    }

    public function kelola(User $user, RplPengajuan $pengajuan): bool
    {
        return $user->isAdminAkademik();
    }
}
