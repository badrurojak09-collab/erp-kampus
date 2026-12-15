<?php

namespace App\Policies;

use App\Models\User;

class PengaturanPerpustakaanPolicy
{
    public function update(User $user): bool
    {
        return $user->isPustakawan();
    }
}
