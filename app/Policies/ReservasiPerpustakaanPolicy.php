<?php

namespace App\Policies;

use App\Models\AnggotaPerpustakaan;
use App\Models\ReservasiPerpustakaan;
use App\Models\User;

class ReservasiPerpustakaanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPustakawan() || $user->isDosen() || $user->isMahasiswa();
    }

    public function view(User $user, ReservasiPerpustakaan $reservasi): bool
    {
        if ($user->isPustakawan()) {
            return true;
        }

        $anggota = AnggotaPerpustakaan::untukPengguna($user);

        return $anggota !== null && $anggota->id === $reservasi->anggota_id;
    }

    public function create(User $user): bool
    {
        return $user->isPustakawan() || $user->isDosen() || $user->isMahasiswa();
    }

    public function cancel(User $user, ReservasiPerpustakaan $reservasi): bool
    {
        return $this->view($user, $reservasi);
    }

    public function kelola(User $user): bool
    {
        return $user->isPustakawan();
    }
}
