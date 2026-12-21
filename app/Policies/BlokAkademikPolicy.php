<?php

namespace App\Policies;

use App\Models\BlokAkademik;
use App\Models\User;

class BlokAkademikPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isDosen() || $user->isMahasiswa() || $user->isOperatorProdi();
    }

    public function create(User $user): bool
    {
        return $user->isAdminAkademik();
    }

    public function update(User $user, BlokAkademik $blok): bool
    {
        return $user->isAdminAkademik();
    }

    public function delete(User $user, BlokAkademik $blok): bool
    {
        return $user->isAdminAkademik() && $blok->mahasiswa()->doesntExist();
    }
}
