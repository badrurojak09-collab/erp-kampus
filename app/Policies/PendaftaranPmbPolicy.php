<?php

namespace App\Policies;

use App\Models\PendaftaranPmb;
use App\Models\User;

class PendaftaranPmbPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminPmb();
    }

    public function view(User $user, PendaftaranPmb $pendaftaranPmb): bool
    {
        return $user->isAdminPmb();
    }

    public function verifikasi(User $user, PendaftaranPmb $pendaftaranPmb): bool
    {
        return $user->isAdminPmb();
    }

    public function aturSkor(User $user, PendaftaranPmb $pendaftaranPmb): bool
    {
        return $user->isAdminPmb();
    }

    public function aturStatus(User $user, PendaftaranPmb $pendaftaranPmb): bool
    {
        return $user->isAdminPmb();
    }

    public function daftarUlang(User $user, PendaftaranPmb $pendaftaranPmb): bool
    {
        return $user->isAdminPmb();
    }
}
