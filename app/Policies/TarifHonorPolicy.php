<?php

namespace App\Policies;

use App\Models\User;

class TarifHonorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminSdm() || $user->isOperatorProdi() || $user->isDosen();
    }

    public function update(User $user): bool
    {
        return $user->isAdminSdm();
    }
}
