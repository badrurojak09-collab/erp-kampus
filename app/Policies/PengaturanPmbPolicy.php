<?php

namespace App\Policies;

use App\Models\PengaturanPmb;
use App\Models\User;

class PengaturanPmbPolicy
{
    public function view(User $user, ?PengaturanPmb $pengaturan = null): bool
    {
        return $user->isAdminPmb();
    }

    public function update(User $user, ?PengaturanPmb $pengaturan = null): bool
    {
        return $user->isAdminPmb();
    }
}
