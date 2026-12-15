<?php

namespace App\Policies;

use App\Models\User;

class UnitKerjaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminSdm();
    }

    public function create(User $user): bool
    {
        return $user->isAdminSdm();
    }

    public function update(User $user): bool
    {
        return $user->isAdminSdm();
    }

    public function delete(User $user): bool
    {
        return $user->isAdminSdm();
    }
}
