<?php

namespace App\Policies;

use App\Models\User;

class AnggotaPerpustakaanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPustakawan();
    }

    public function create(User $user): bool
    {
        return $user->isPustakawan();
    }

    public function delete(User $user): bool
    {
        return $user->isPustakawan();
    }
}
