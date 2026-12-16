<?php

namespace App\Policies;

use App\Models\Cuti;
use App\Models\User;
use App\Services\CutiService;

class CutiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminSdm() || $user->isOperatorProdi() || $user->isDosen();
    }

    public function view(User $user, Cuti $cuti): bool
    {
        if ($user->isAdminSdm()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id !== null && $user->prodi_id === $cuti->pegawai?->prodi_id;
        }

        if ($user->isDosen() && $user->pegawai_id !== null) {
            if ($user->pegawai_id === $cuti->pegawai_id) {
                return true;
            }

            return $cuti->pegawai?->atasan_id !== null && $user->pegawai_id === $cuti->pegawai->atasan_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdminSdm() || ($user->isDosen() && $user->pegawai_id !== null);
    }

    public function rekomendasi(User $user, Cuti $cuti): bool
    {
        return app(CutiService::class)->adalahAtasanAtauKaprodi($cuti, $user);
    }

    public function setujui(User $user, Cuti $cuti): bool
    {
        return $this->bukanPemohon($user, $cuti) && $user->isAdminSdm();
    }

    public function tolak(User $user, Cuti $cuti): bool
    {
        return $this->bukanPemohon($user, $cuti) && $user->isAdminSdm();
    }

    private function bukanPemohon(User $user, Cuti $cuti): bool
    {
        $pegawai = $cuti->pegawai;

        if ($pegawai === null) {
            return true;
        }

        if ($pegawai->user_id !== null && $pegawai->user_id === $user->id) {
            return false;
        }

        return $user->pegawai_id === null || $user->pegawai_id !== $pegawai->id;
    }
}
