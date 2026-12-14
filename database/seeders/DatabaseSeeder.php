<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Isi database dengan peran, pengguna demo, dan data contoh.
     */
    public function run(): void
    {
        $this->call([
            PeranDanPenggunaSeeder::class,
            FakultasSeeder::class,
            ProdiSeeder::class,
            TahunAkademikSeeder::class,
            DosenSeeder::class,
            MahasiswaSeeder::class,
            MataKuliahSeeder::class,
            AkunTerkaitSeeder::class,
        ]);
    }
}
