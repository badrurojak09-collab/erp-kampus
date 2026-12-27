<?php

namespace Database\Seeders\Demo;

use App\Models\CekKemiripan;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoCekKemiripanSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@kampus.test')->first() ?? User::first();

        for ($i = 1; $i <= 5; $i++) {
            CekKemiripan::firstOrCreate(
                ['jenis_dokumen' => 'tugas', 'dokumen_id' => $i],
                [
                    'isi_teks' => 'Teks contoh dokumen '.$i.' untuk cek kemiripan.',
                    'jumlah_kata' => 120 + $i * 10,
                    'status_ekstraksi' => 'selesai',
                    'persentase' => rand(5, 40),
                    'jumlah_kata_mirip' => rand(5, 30),
                    'sumber' => 'Repositori internal',
                    'dibuat_oleh_id' => $admin?->id,
                ],
            );
        }
    }
}
