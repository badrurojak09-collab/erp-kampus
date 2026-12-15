<?php

namespace App\Policies;

use App\Models\Pembayaran;
use App\Models\User;

class PembayaranPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminKeuangan() || $user->isOperatorProdi();
    }

    public function view(User $user, Pembayaran $pembayaran): bool
    {
        if ($user->isAdminKeuangan()) {
            return true;
        }

        $mahasiswa = $pembayaran->tagihan?->mahasiswa;

        if ($user->isOperatorProdi()) {
            return $user->prodi_id !== null && $user->prodi_id === $mahasiswa?->prodi_id;
        }

        return $user->isMahasiswa()
            && $user->mahasiswa_id !== null
            && $user->mahasiswa_id === $pembayaran->tagihan?->mahasiswa_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdminKeuangan();
    }

    public function verifikasi(User $user): bool
    {
        return $user->isAdminKeuangan();
    }

    public function tolak(User $user): bool
    {
        return $user->isAdminKeuangan();
    }
}
