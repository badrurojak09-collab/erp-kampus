<?php

namespace App\Policies;

use App\Models\GelombangPmb;
use App\Models\User;

class GelombangPmbPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminPmb();
    }

    public function view(User $user, GelombangPmb $gelombangPmb): bool
    {
        return $user->isAdminPmb();
    }

    public function create(User $user): bool
    {
        return $user->isAdminPmb();
    }

    public function update(User $user, GelombangPmb $gelombangPmb): bool
    {
        return $user->isAdminPmb();
    }

    public function delete(User $user, GelombangPmb $gelombangPmb): bool
    {
        return $user->isAdminPmb();
    }
}
