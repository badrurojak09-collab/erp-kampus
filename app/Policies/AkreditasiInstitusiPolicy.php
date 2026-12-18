<?php

namespace App\Policies;

use App\Models\AkreditasiInstitusi;
use App\Models\User;

class AkreditasiInstitusiPolicy
{
    public function view(User $user, AkreditasiInstitusi $akreditasiInstitusi): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdminPmb() || $user->isAdminSpmi();
    }

    public function update(User $user, AkreditasiInstitusi $akreditasiInstitusi): bool
    {
        return $user->isAdminPmb() || $user->isAdminSpmi();
    }

    public function delete(User $user, AkreditasiInstitusi $akreditasiInstitusi): bool
    {
        return $user->isAdminPmb() || $user->isAdminSpmi();
    }
}
