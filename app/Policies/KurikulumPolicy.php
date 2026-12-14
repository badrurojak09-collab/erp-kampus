<?php

namespace App\Policies;

use App\Models\Kurikulum;
use App\Models\User;

class KurikulumPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isOperatorProdi();
    }

    public function view(User $user, Kurikulum $kurikulum): bool
    {
        return $user->isAdminAkademik()
            || ($user->isOperatorProdi() && $user->prodi_id === $kurikulum->prodi_id);
    }

    public function create(User $user): bool
    {
        return $user->isAdminAkademik();
    }

    public function update(User $user, Kurikulum $kurikulum): bool
    {
        return $user->isAdminAkademik();
    }

    public function delete(User $user, Kurikulum $kurikulum): bool
    {
        return $user->isAdminAkademik();
    }
}
