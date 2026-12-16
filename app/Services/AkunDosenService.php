<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class AkunDosenService
{
    /**
     * Pastikan dosen aktif memiliki akun pengguna dengan peran dosen.
     * Dosen nonaktif tidak dibuatkan akun baru.
     */
    public function pastikanAkun(Dosen $dosen): ?User
    {
        if ($dosen->status !== 'aktif') {
            return null;
        }

        if ($dosen->user_id !== null) {
            $user = User::find($dosen->user_id);

            if ($user !== null) {
                $this->pastikanPeran($user);

                return $user;
            }
        }

        $pegawai = $dosen->pegawai ?? Pegawai::where('nip', $dosen->nidn)->first();
        $email = $this->emailUtama($dosen, $pegawai);
        $user = User::where('email', $email)->first();

        if ($user !== null && ! $this->bolehDipakai($user, $dosen)) {
            $email = $this->emailAlternatif($dosen, $pegawai);
            $user = User::where('email', $email)->first();
        }

        if ($user === null) {
            $tanggalLahir = $dosen->tanggal_lahir ?? $pegawai?->tanggal_lahir;
            $sandi = $tanggalLahir !== null ? $tanggalLahir->format('dmY') : 'Kampus123!';

            $user = User::create([
                'name' => $dosen->nama,
                'email' => $email,
                'password' => $sandi,
                'email_verified_at' => now(),
            ]);
        }

        $this->pastikanPeran($user);
        $dosen->forceFill(['user_id' => $user->id])->saveQuietly();

        return $user;
    }

    /**
     * Sinkronkan akun untuk semua dosen aktif lama yang belum punya akun.
     *
     * @return array{dibuat:int, sudah_ada:int, dilewati:int}
     */
    public function sinkronkanSemua(): array
    {
        $hasil = ['dibuat' => 0, 'sudah_ada' => 0, 'dilewati' => 0];

        Dosen::withTrashed()->orderBy('id')->get()->each(function (Dosen $dosen) use (&$hasil) {
            if ($dosen->trashed() || $dosen->status !== 'aktif') {
                $hasil['dilewati']++;

                return;
            }

            if ($dosen->user_id !== null && User::whereKey($dosen->user_id)->exists()) {
                $this->pastikanAkun($dosen);
                $hasil['sudah_ada']++;

                return;
            }

            $user = $this->pastikanAkun($dosen);

            if ($user !== null) {
                $hasil['dibuat']++;
            } else {
                $hasil['dilewati']++;
            }
        });

        return $hasil;
    }

    private function pastikanPeran(User $user): void
    {
        Role::findOrCreate('dosen', 'web');

        if (! $user->hasRole('dosen')) {
            $user->assignRole('dosen');
        }
    }

    private function bolehDipakai(User $user, Dosen $dosen): bool
    {
        if ($user->dosen !== null && $user->dosen->id !== $dosen->id) {
            return false;
        }

        $peranLain = $user->getRoleNames()->reject(fn (string $peran) => $peran === 'dosen');

        return $peranLain->isEmpty();
    }

    private function emailUtama(Dosen $dosen, ?Pegawai $pegawai): string
    {
        $email = trim((string) ($dosen->email ?: $pegawai?->email));

        if ($email !== '' && Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:100']])->passes()) {
            return strtolower($email);
        }

        return $this->emailAlternatif($dosen, null, 0);
    }

    private function emailAlternatif(Dosen $dosen, ?Pegawai $pegawai, int $mulai = 0): string
    {
        $domain = $this->domainEmail();
        $nidn = preg_replace('/[^0-9a-zA-Z]/', '', (string) $dosen->nidn) ?: (string) $dosen->id;
        $dasar = 'dosen.'.strtolower($nidn);
        $nomor = $mulai;

        do {
            $email = $nomor === 0 ? $dasar.'@'.$domain : $dasar.'.'.$nomor.'@'.$domain;
            $nomor++;

            if (! User::where('email', $email)->exists()) {
                return $email;
            }
        } while ($nomor < 1000);

        return $dasar.'.'.uniqid().'@'.$domain;
    }

    private function domainEmail(): string
    {
        $emailInstitusi = (string) config('sistem.email', 'info@kampus.test');
        $posisi = strrpos($emailInstitusi, '@');

        return $posisi === false ? 'kampus.test' : substr($emailInstitusi, $posisi + 1);
    }
}
