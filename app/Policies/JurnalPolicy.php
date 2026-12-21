<?php

namespace App\Policies;

use App\Models\Jurnal;
use App\Models\User;

class JurnalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminKeuangan();
    }

    public function view(User $user, Jurnal $jurnal): bool
    {
        return $user->isAdminKeuangan();
    }

    public function create(User $user): bool
    {
        return $user->isAdminKeuangan();
    }
}
