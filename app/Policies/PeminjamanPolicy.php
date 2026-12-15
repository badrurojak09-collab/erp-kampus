<?php

namespace App\Policies;

use App\Models\Peminjaman;
use App\Models\User;

class PeminjamanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPustakawan() || $user->isDosen() || $user->isMahasiswa();
    }

    public function view(User $user, Peminjaman $peminjaman): bool
    {
        if ($user->isPustakawan()) {
            return true;
        }

        $anggota = $peminjaman->anggota;

        if ($anggota === null) {
            return false;
        }

        return ($anggota->tipe === 'mahasiswa' && $anggota->mahasiswa_id === $user->mahasiswa_id)
            || ($anggota->tipe === 'dosen' && $anggota->dosen_id === $user->dosen_id)
            || ($anggota->tipe === 'pegawai' && $anggota->pegawai_id === $user->pegawai_id);
    }

    public function create(User $user): bool
    {
        return $user->isPustakawan();
    }

    public function proses(User $user): bool
    {
        return $user->isPustakawan();
    }
}
