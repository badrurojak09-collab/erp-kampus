<?php

namespace Database\Seeders;

use App\Models\TarifHonor;
use Illuminate\Database\Seeder;

class TarifHonorSeeder extends Seeder
{
    public function run(): void
    {
        if (TarifHonor::where('is_aktif', true)->exists()) {
            return;
        }

        TarifHonor::create([
            'dasar' => 'per_jam',
            'nominal' => 150000,
            'is_aktif' => true,
        ]);
    }
}
