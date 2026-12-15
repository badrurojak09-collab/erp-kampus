<?php

namespace App\Policies;

use App\Models\Kuitansi;
use App\Models\User;

class KuitansiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminKeuangan() || $user->isOperatorProdi() || $user->isMahasiswa();
    }

    public function view(User $user, Kuitansi $kuitansi): bool
    {
        $mahasiswa = $kuitansi->pembayaran?->tagihan?->mahasiswa;

        if ($user->isAdminKeuangan()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id !== null && $user->prodi_id === $mahasiswa?->prodi_id;
        }

        return $user->isMahasiswa()
            && $user->mahasiswa_id !== null
            && $user->mahasiswa_id === $kuitansi->pembayaran?->tagihan?->mahasiswa_id;
    }
}
