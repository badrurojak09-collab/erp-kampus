<?php

namespace App\Policies;

use App\Models\User;

class JenisTagihanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminKeuangan() || $user->isOperatorProdi();
    }

    public function view(User $user): bool
    {
        return $user->isAdminKeuangan() || $user->isOperatorProdi();
    }

    public function create(User $user): bool
    {
        return $user->isAdminKeuangan();
    }

    public function update(User $user): bool
    {
        return $user->isAdminKeuangan();
    }

    public function delete(User $user): bool
    {
        return $user->isAdminKeuangan();
    }
}
