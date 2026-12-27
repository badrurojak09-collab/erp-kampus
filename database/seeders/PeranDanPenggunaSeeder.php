<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PeranDanPenggunaSeeder extends Seeder
{
    /**
     * Buat peran dan satu pengguna demo untuk setiap peran.
     * Kata sandi semua akun demo: Kampus123!
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $peran = ['super_admin', 'admin_akademik', 'admin_keuangan', 'admin_sdm', 'pustakawan', 'admin_umum', 'admin_pmb', 'admin_spmi', 'operator_prodi', 'dosen', 'mahasiswa'];

        foreach ($peran as $namaPeran) {
            Role::findOrCreate($namaPeran, 'web');
        }

        // Precompute satu hash bcrypt (cost rendah) untuk sandi yang sama.
        $hashSandi = Hash::make('Kampus123!', ['rounds' => 4]);

        $pengguna = [
            ['peran' => 'super_admin', 'name' => 'Super Admin Kampus', 'email' => 'superadmin@kampus.test'],
            ['peran' => 'admin_akademik', 'name' => 'Admin Akademik', 'email' => 'admin.akademik@kampus.test'],
            ['peran' => 'admin_keuangan', 'name' => 'Admin Keuangan', 'email' => 'keuangan@kampus.test'],
            ['peran' => 'admin_sdm', 'name' => 'Admin SDM', 'email' => 'sdm@kampus.test'],
            ['peran' => 'pustakawan', 'name' => 'Pustakawan', 'email' => 'pustakawan@kampus.test'],
            ['peran' => 'admin_umum', 'name' => 'Admin Umum', 'email' => 'umum@kampus.test'],
            ['peran' => 'admin_pmb', 'name' => 'Admin PMB', 'email' => 'pmb@kampus.test'],
            ['peran' => 'admin_spmi', 'name' => 'Admin SPMI & AMI', 'email' => 'spmi@kampus.test'],
            ['peran' => 'operator_prodi', 'name' => 'Operator Prodi', 'email' => 'operator.prodi@kampus.test'],
            ['peran' => 'dosen', 'name' => 'Dosen Contoh', 'email' => 'dosen@kampus.test'],
            ['peran' => 'mahasiswa', 'name' => 'Mahasiswa Contoh', 'email' => 'mahasiswa@kampus.test'],
        ];

        foreach ($pengguna as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                ['name' => $data['name'], 'password' => $hashSandi, 'email_verified_at' => now()],
            );

            $user->syncRoles([$data['peran']]);
        }
    }
}
