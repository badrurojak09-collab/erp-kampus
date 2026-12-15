<?php

namespace App\Policies;

use App\Models\User;

class BukuPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isPustakawan();
    }

    public function update(User $user): bool
    {
        return $user->isPustakawan();
    }

    public function delete(User $user): bool
    {
        return $user->isPustakawan();
    }
}
