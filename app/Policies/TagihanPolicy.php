<?php

namespace App\Policies;

use App\Models\Tagihan;
use App\Models\User;

class TagihanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminKeuangan() || $user->isOperatorProdi();
    }

    public function view(User $user, Tagihan $tagihan): bool
    {
        if ($user->isAdminKeuangan()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id !== null
                && $user->prodi_id === $tagihan->mahasiswa?->prodi_id;
        }

        return $user->isMahasiswa()
            && $user->mahasiswa_id !== null
            && $user->mahasiswa_id === $tagihan->mahasiswa_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdminKeuangan();
    }

    public function delete(User $user): bool
    {
        return $user->isAdminKeuangan();
    }

    public function update(User $user, Tagihan $tagihan): bool
    {
        return $user->isAdminKeuangan();
    }
}
