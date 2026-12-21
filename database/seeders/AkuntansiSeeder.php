<?php

namespace Database\Seeders;

use App\Models\AkunKeuangan;
use Illuminate\Database\Seeder;

class AkuntansiSeeder extends Seeder
{
    public function run(): void
    {
        foreach (AkunKeuangan::DASAR as $akun) {
            AkunKeuangan::firstOrCreate(
                ['kode' => $akun['kode']],
                ['nama' => $akun['nama'], 'tipe' => $akun['tipe'], 'is_aktif' => true],
            );
        }
    }
}
