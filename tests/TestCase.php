<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    /**
     * Buat pengguna uji dengan peran tertentu. Peran dibuat bila belum ada.
     */
    protected function pengguna(string $peran = 'admin_akademik'): User
    {
        Role::findOrCreate($peran, 'web');

        $pengguna = User::factory()->create();
        $pengguna->assignRole($peran);

        return $pengguna;
    }
}
