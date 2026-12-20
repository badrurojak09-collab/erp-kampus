<?php

namespace App\Policies;

use App\Models\Kelas;
use App\Models\User;

class KelasPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isOperatorProdi() || $user->isDosen();
    }

    public function view(User $user, Kelas $kelas): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id === $kelas->mataKuliah?->prodi_id;
        }

        return $user->isDosen() && $user->dosen_id === $kelas->dosen_id;
    }

    public function create(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isOperatorProdi();
    }

    public function update(User $user, Kelas $kelas): bool
    {
        return $this->kelolaKelas($user, $kelas);
    }

    public function delete(User $user, Kelas $kelas): bool
    {
        return $this->kelolaKelas($user, $kelas);
    }

    public function kelolaAbsensi(User $user, Kelas $kelas): bool
    {
        return $this->kelolaNilai($user, $kelas);
    }

    public function kelolaNilai(User $user, Kelas $kelas): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        if ($user->isOperatorProdi()) {
            return $user->prodi_id === $kelas->mataKuliah?->prodi_id;
        }

        return $user->isDosen() && $user->dosen_id === $kelas->dosen_id;
    }

    public function sahkanNilai(User $user, Kelas $kelas): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        return $user->isOperatorProdi() && $user->prodi_id === $kelas->mataKuliah?->prodi_id;
    }

    private function kelolaKelas(User $user, Kelas $kelas): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        return $user->isOperatorProdi() && $user->prodi_id === $kelas->mataKuliah?->prodi_id;
    }
}
