<?php

namespace App\Policies;

use App\Models\LkdKegiatan;
use App\Models\User;

class LkdKegiatanPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->pengelola($user) || $user->isDosen();
    }

    public function view(User $user, LkdKegiatan $kegiatan): bool
    {
        return $this->dalamLingkup($user, $kegiatan);
    }

    public function create(User $user): bool
    {
        return $this->pengelola($user) || $user->isDosen();
    }

    public function update(User $user, LkdKegiatan $kegiatan): bool
    {
        return $this->dalamLingkup($user, $kegiatan) && $kegiatan->status_verifikasi === 'belum';
    }

    public function delete(User $user, LkdKegiatan $kegiatan): bool
    {
        return $this->dalamLingkup($user, $kegiatan) && $kegiatan->status_verifikasi === 'belum';
    }

    public function verifikasi(User $user, LkdKegiatan $kegiatan): bool
    {
        return $user->isAdminSdm();
    }

    public function bukaVerifikasi(User $user, LkdKegiatan $kegiatan): bool
    {
        return $user->isAdminSdm() || $user->isAdminAkademik();
    }

    private function pengelola(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isAdminSdm() || $user->isOperatorProdi();
    }

    private function dalamLingkup(User $user, LkdKegiatan $kegiatan): bool
    {
        if ($user->isAdminAkademik() || $user->isAdminSdm()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id !== null && $user->prodi_id === $kegiatan->dosen?->prodi_id;
        }

        if ($user->isDosen()) {
            return $user->dosen !== null && $user->dosen->id === $kegiatan->dosen_id;
        }

        return false;
    }
}
