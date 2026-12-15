<?php

namespace App\Policies;

use App\Models\User;

class MutasiAsetPolicy
{
    public function create(User $user): bool
    {
        return $user->isAdminUmum();
    }
}
