<?php

namespace Database\Seeders;

use App\Models\BatasNilai;
use Illuminate\Database\Seeder;

class BatasNilaiSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['huruf' => 'A', 'batas_bawah' => 85, 'bobot_ipk' => 4.00],
            ['huruf' => 'AB', 'batas_bawah' => 80, 'bobot_ipk' => 3.50],
            ['huruf' => 'B', 'batas_bawah' => 73, 'bobot_ipk' => 3.00],
            ['huruf' => 'BC', 'batas_bawah' => 65, 'bobot_ipk' => 2.50],
            ['huruf' => 'C', 'batas_bawah' => 60, 'bobot_ipk' => 2.00],
            ['huruf' => 'D', 'batas_bawah' => 50, 'bobot_ipk' => 1.00],
            ['huruf' => 'E', 'batas_bawah' => 0, 'bobot_ipk' => 0.00],
        ];

        foreach ($data as $baris) {
            BatasNilai::updateOrCreate(['huruf' => $baris['huruf']], $baris);
        }
    }
}
