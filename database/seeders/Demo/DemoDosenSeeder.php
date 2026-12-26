<?php

namespace Database\Seeders\Demo;

use App\Models\Dosen;
use App\Models\Prodi;
use Illuminate\Database\Seeder;

class DemoDosenSeeder extends Seeder
{
    public function run(): void
    {
        $prodi = Prodi::orderBy('id')->get();
        $jumlah = 70;
        $jabatan = ['Asisten Ahli', 'Lektor', 'Lektor Kepala'];
        $pendidikan = ['S2', 'S3'];

        for ($i = 1; $i <= $jumlah; $i++) {
            $p = $prodi[($i - 1) % $prodi->count()];
            $nidn = '07'.str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT);

            Dosen::updateOrCreate(
                ['nidn' => $nidn],
                [
                    'nama' => 'Dosen Demo '.$i.', S.T., M.T.',
                    'tanggal_lahir' => now()->subYears(35 + ($i % 15))->subDays($i)->toDateString(),
                    'prodi_id' => $p->id,
                    'jabatan_akademik' => $jabatan[$i % count($jabatan)],
                    'pendidikan_terakhir' => $pendidikan[$i % count($pendidikan)],
                    'status' => 'aktif',
                ],
            );
        }
    }
}
