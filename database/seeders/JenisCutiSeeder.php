<?php

namespace Database\Seeders;

use App\Models\JenisCuti;
use Illuminate\Database\Seeder;

class JenisCutiSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['kode' => 'TAHUNAN', 'nama' => 'Cuti Tahunan', 'butuh_saldo' => true],
            ['kode' => 'SAKIT', 'nama' => 'Cuti Sakit', 'butuh_saldo' => true],
            ['kode' => 'MELAHIRKAN', 'nama' => 'Cuti Melahirkan', 'butuh_saldo' => true],
            ['kode' => 'BESAR', 'nama' => 'Cuti Besar', 'butuh_saldo' => true],
            ['kode' => 'IZIN', 'nama' => 'Izin', 'butuh_saldo' => false],
        ];

        foreach ($data as $item) {
            JenisCuti::updateOrCreate(['kode' => $item['kode']], $item);
        }
    }
}
