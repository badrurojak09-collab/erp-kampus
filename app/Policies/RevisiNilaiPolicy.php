<?php

namespace App\Policies;

use App\Models\RevisiNilai;
use App\Models\User;

class RevisiNilaiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdminAkademik() || $user->isOperatorProdi();
    }

    public function setujui(User $user, RevisiNilai $revisi): bool
    {
        return $this->bolehPutuskan($user, $revisi);
    }

    public function tolak(User $user, RevisiNilai $revisi): bool
    {
        return $this->bolehPutuskan($user, $revisi);
    }

    private function bolehPutuskan(User $user, RevisiNilai $revisi): bool
    {
        if ($user->isAdminAkademik()) {
            return true;
        }

        if (! $user->isOperatorProdi()) {
            return false;
        }

        $prodiId = $revisi->nilai?->komponenNilai?->kelas?->mataKuliah?->prodi_id;

        return $user->prodi_id !== null && $user->prodi_id === $prodiId;
    }
}
