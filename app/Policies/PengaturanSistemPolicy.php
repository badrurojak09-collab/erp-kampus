<?php

namespace App\Policies;

use App\Models\PengaturanSistem;
use App\Models\User;

class PengaturanSistemPolicy
{
    public function view(User $user, ?PengaturanSistem $pengaturan = null): bool
    {
        return $user->hasRole('super_admin');
    }

    public function update(User $user, ?PengaturanSistem $pengaturan = null): bool
    {
        return $user->hasRole('super_admin');
    }
}
