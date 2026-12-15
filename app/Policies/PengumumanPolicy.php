<?php

namespace App\Policies;

use App\Models\Pengumuman;
use App\Models\User;

class PengumumanPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Pengumuman $pengumuman): bool
    {
        if ($user->isAdminUmum()) {
            return true;
        }

        return $pengumuman->status === 'terbit'
            && $pengumuman->tanggal_mulai?->lte(now())
            && $pengumuman->tanggal_berakhir?->gte(now())
            && $this->cocokTarget($user, $pengumuman);
    }

    public function create(User $user): bool
    {
        return $user->isAdminUmum();
    }

    public function update(User $user): bool
    {
        return $user->isAdminUmum();
    }

    public function delete(User $user): bool
    {
        return $user->isAdminUmum();
    }

    private function cocokTarget(User $user, Pengumuman $pengumuman): bool
    {
        return match ($pengumuman->target) {
            'semua' => true,
            'peran' => $user->hasRole($pengumuman->target_peran),
            'prodi' => $user->prodiEfektifId() !== null
                && $user->prodiEfektifId() === $pengumuman->target_prodi_id,
            default => false,
        };
    }
}
