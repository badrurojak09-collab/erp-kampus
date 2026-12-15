<?php

namespace App\Policies;

use App\Models\User;

class AsetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminUmum();
    }

    public function view(User $user): bool
    {
        return $user->isAdminUmum();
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
}
