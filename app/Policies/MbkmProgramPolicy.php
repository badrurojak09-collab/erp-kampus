<?php

namespace App\Policies;

use App\Models\MbkmProgram;
use App\Models\User;

class MbkmProgramPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isDosen() || $user->isMahasiswa() || $user->isOperatorProdi();
    }

    public function view(User $user, MbkmProgram $program): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->isAdminAkademik();
    }

    public function update(User $user, MbkmProgram $program): bool
    {
        return $user->isAdminAkademik();
    }

    public function delete(User $user, MbkmProgram $program): bool
    {
        return $user->isAdminAkademik() && $program->pendaftar()->doesntExist();
    }
}
