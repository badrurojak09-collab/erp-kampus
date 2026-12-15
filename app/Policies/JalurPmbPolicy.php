<?php

namespace App\Policies;

use App\Models\JalurPmb;
use App\Models\User;

class JalurPmbPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminPmb();
    }

    public function view(User $user, JalurPmb $jalurPmb): bool
    {
        return $user->isAdminPmb();
    }

    public function create(User $user): bool
    {
        return $user->isAdminPmb();
    }

    public function update(User $user, JalurPmb $jalurPmb): bool
    {
        return $user->isAdminPmb();
    }

    public function delete(User $user, JalurPmb $jalurPmb): bool
    {
        return $user->isAdminPmb();
    }
}
