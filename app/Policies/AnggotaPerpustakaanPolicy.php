<?php

namespace App\Policies;

use App\Models\AnggotaPerpustakaan;
use App\Models\User;

class AnggotaPerpustakaanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPustakawan();
    }

    public function create(User $user): bool
    {
        return $user->isPustakawan();
    }

    public function update(User $user): bool
    {
        return $user->isPustakawan();
    }

    public function delete(User $user): bool
    {
        return $user->isPustakawan();
    }

    public function kartu(User $user, AnggotaPerpustakaan $anggota): bool
    {
        if ($user->isPustakawan()) {
            return true;
        }

        return ($anggota->tipe === 'mahasiswa' && $anggota->mahasiswa_id !== null && $anggota->mahasiswa_id === $user->mahasiswa_id)
            || ($anggota->tipe === 'dosen' && $anggota->dosen_id !== null && $anggota->dosen_id === $user->dosen_id)
            || ($anggota->tipe === 'pegawai' && $anggota->pegawai_id !== null && $anggota->pegawai_id === $user->pegawai_id);
    }
}
