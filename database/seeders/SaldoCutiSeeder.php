<?php

namespace Database\Seeders;

use App\Models\Pegawai;
use App\Models\SaldoCuti;
use Illuminate\Database\Seeder;

class SaldoCutiSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Pegawai::orderBy('id')->get() as $pegawai) {
            SaldoCuti::updateOrCreate(
                ['pegawai_id' => $pegawai->id, 'tahun' => now()->year],
                ['saldo_awal' => 12, 'terpakai' => 0],
            );
        }
    }
}
