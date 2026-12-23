<?php

namespace App\Policies;

use App\Models\MahasiswaPindahan;
use App\Models\PindahanKonversi;
use App\Models\User;

class PindahanKonversiPolicy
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

    private function bolehKelola(User $user, MahasiswaPindahan $pindahan): bool
    {
        return $this->dalamCakupan($user, $pindahan) && $pindahan->bisaDikelolaKonversi();
    }

    public function viewAny(User $user, MahasiswaPindahan $pindahan): bool
    {
        return $this->dalamCakupan($user, $pindahan);
    }

    public function view(User $user, PindahanKonversi $konversi): bool
    {
        $pindahan = $konversi->pindahan;

        return $pindahan !== null && $this->dalamCakupan($user, $pindahan);
    }

    public function create(User $user, MahasiswaPindahan $pindahan): bool
    {
        return $this->bolehKelola($user, $pindahan);
    }

    public function update(User $user, PindahanKonversi $konversi): bool
    {
        $pindahan = $konversi->pindahan;

        return $pindahan !== null && $this->bolehKelola($user, $pindahan);
    }

    public function delete(User $user, PindahanKonversi $konversi): bool
    {
        $pindahan = $konversi->pindahan;

        return $pindahan !== null && $this->bolehKelola($user, $pindahan);
    }

    public function setujui(User $user, PindahanKonversi $konversi): bool
    {
        $pindahan = $konversi->pindahan;

        return $pindahan !== null
            && $this->bolehKelola($user, $pindahan)
            && $konversi->status !== 'disetujui'
            && $konversi->mata_kuliah_id !== null;
    }

    public function tolak(User $user, PindahanKonversi $konversi): bool
    {
        $pindahan = $konversi->pindahan;

        return $pindahan !== null
            && $this->bolehKelola($user, $pindahan)
            && $konversi->status !== 'ditolak';
    }
}
