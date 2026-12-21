<?php

namespace App\Policies;

use App\Models\AkunKeuangan;
use App\Models\User;

class AkunKeuanganPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminKeuangan();
    }

    public function create(User $user): bool
    {
        return $user->isAdminKeuangan();
    }

    public function update(User $user, AkunKeuangan $akun): bool
    {
        return $user->isAdminKeuangan();
    }
}
