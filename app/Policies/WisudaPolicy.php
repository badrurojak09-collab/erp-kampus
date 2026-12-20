<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wisuda;

class WisudaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isMahasiswa();
    }

    public function view(User $user, Wisuda $wisuda): bool
    {
        return $user->isAdminAkademik() || $user->isMahasiswa();
    }

    public function create(User $user): bool
    {
        return $user->isAdminAkademik();
    }

    public function kelola(User $user, Wisuda $wisuda): bool
    {
        return $user->isAdminAkademik();
    }

    public function daftar(User $user, Wisuda $wisuda): bool
    {
        return $user->isMahasiswa();
    }
}
