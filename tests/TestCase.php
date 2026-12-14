<?php

namespace Tests;

use App\Models\BatasNilai;
use App\Models\User;
use Database\Seeders\BatasNilaiSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (Schema::hasTable('batas_nilai') && BatasNilai::query()->doesntExist()) {
            $this->seed(BatasNilaiSeeder::class);
        }
    }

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
