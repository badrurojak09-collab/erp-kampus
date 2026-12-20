<?php

namespace App\Policies;

use App\Models\Skripsi;
use App\Models\User;

class SkripsiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isOperatorProdi() || $user->isDosen() || $user->isMahasiswa();
    }

    public function view(User $user, Skripsi $skripsi): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id !== null && $user->prodi_id === $skripsi->mahasiswa?->prodi_id;
        }

        if ($user->isDosen()) {
            return $user->dosen_id !== null && $skripsi->melibatkanDosen((int) $user->dosen_id);
        }

        return $user->isMahasiswa() && $user->mahasiswa_id === $skripsi->mahasiswa_id;
    }

    public function create(User $user): bool
    {
        return $user->isMahasiswa();
    }

    public function kelola(User $user, Skripsi $skripsi): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        return $user->isOperatorProdi()
            && $user->prodi_id !== null
            && $user->prodi_id === $skripsi->mahasiswa?->prodi_id;
    }

    public function tinjauBimbingan(User $user, Skripsi $skripsi): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        return $user->isDosen()
            && $user->dosen_id !== null
            && in_array((int) $user->dosen_id, [
                (int) $skripsi->dosen_pembimbing1_id,
                (int) $skripsi->dosen_pembimbing2_id,
            ], true);
    }

    public function inputNilai(User $user, Skripsi $skripsi): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        return $user->isDosen()
            && $user->dosen_id !== null
            && $skripsi->melibatkanDosen((int) $user->dosen_id);
    }

    public function isiBimbingan(User $user, Skripsi $skripsi): bool
    {
        return $user->isMahasiswa() && $user->mahasiswa_id === $skripsi->mahasiswa_id;
    }

    public function ajukanRevisiFinal(User $user, Skripsi $skripsi): bool
    {
        return $user->isMahasiswa() && $user->mahasiswa_id === $skripsi->mahasiswa_id;
    }
}
