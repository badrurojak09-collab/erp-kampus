<?php

namespace App\Policies;

use App\Models\RplMataKuliah;
use App\Models\User;

class RplMataKuliahPolicy
{
    public function nilai(User $user, RplMataKuliah $item): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        return $user->isDosen()
            && $user->dosen_id !== null
            && (int) $user->dosen_id === (int) $item->asesor_id;
    }
}
