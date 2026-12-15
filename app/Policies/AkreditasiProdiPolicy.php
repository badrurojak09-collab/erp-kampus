<?php

namespace App\Policies;

use App\Models\AkreditasiProdi;
use App\Models\User;

class AkreditasiProdiPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AkreditasiProdi $akreditasiProdi): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdminPmb();
    }

    public function update(User $user, AkreditasiProdi $akreditasiProdi): bool
    {
        return $user->isAdminPmb();
    }

    public function delete(User $user, AkreditasiProdi $akreditasiProdi): bool
    {
        return $user->isAdminPmb();
    }
}
