<?php

namespace App\Policies;

use App\Models\MahasiswaPindahan;
use App\Models\User;

class MahasiswaPindahanPolicy
{
    private function dalamCakupan(User $user, MahasiswaPindahan $pindahan): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id !== null
                && (int) $user->prodi_id === (int) $pindahan->prodi_id;
        }

        return false;
    }

    public function viewAny(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isOperatorProdi();
    }

    public function view(User $user, MahasiswaPindahan $pindahan): bool
    {
        return $this->dalamCakupan($user, $pindahan);
    }

    public function create(User $user): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        return $user->isOperatorProdi() && $user->prodi_id !== null;
    }

    public function update(User $user, MahasiswaPindahan $pindahan): bool
    {
        return $this->dalamCakupan($user, $pindahan) && $pindahan->bisaDiedit();
    }

    public function delete(User $user, MahasiswaPindahan $pindahan): bool
    {
        return $this->dalamCakupan($user, $pindahan) && $pindahan->bisaDihapus();
    }

    public function ajukan(User $user, MahasiswaPindahan $pindahan): bool
    {
        return $this->dalamCakupan($user, $pindahan) && $pindahan->bisaDiajukan();
    }

    public function verifikasi(User $user, MahasiswaPindahan $pindahan): bool
    {
        return $this->dalamCakupan($user, $pindahan) && $pindahan->bisaDiverifikasi();
    }

    public function setujui(User $user, MahasiswaPindahan $pindahan): bool
    {
        return $this->dalamCakupan($user, $pindahan) && $pindahan->bisaDisetujui();
    }

    public function tolak(User $user, MahasiswaPindahan $pindahan): bool
    {
        return $this->dalamCakupan($user, $pindahan) && $pindahan->bisaDitolak();
    }
}
