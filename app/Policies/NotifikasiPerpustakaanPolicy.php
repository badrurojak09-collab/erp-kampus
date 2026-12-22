<?php

namespace App\Policies;

use App\Models\AnggotaPerpustakaan;
use App\Models\NotifikasiPerpustakaan;
use App\Models\User;

class NotifikasiPerpustakaanPolicy
{
    public function view(User $user, NotifikasiPerpustakaan $notifikasi): bool
    {
        if ($user->isPustakawan()) {
            return true;
        }

        $anggota = AnggotaPerpustakaan::untukPengguna($user);

        return $anggota !== null && $anggota->id === $notifikasi->anggota_id;
    }

    public function baca(User $user, NotifikasiPerpustakaan $notifikasi): bool
    {
        return $this->view($user, $notifikasi);
    }
}
