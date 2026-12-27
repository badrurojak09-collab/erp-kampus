<?php

namespace Database\Seeders\Demo;

use App\Models\Dosen;
use App\Models\Prodi;
use Illuminate\Database\Seeder;

class DemoDosenSeeder extends Seeder
{
    public function run(): void
    {
        config(['hashing.bcrypt.rounds' => 4]);

        $generator = new DemoNamaGenerator(20261227);
        $prodi = Prodi::orderBy('id')->get();
        $jumlah = 78;
        $jabatan = ['Asisten Ahli', 'Lektor', 'Lektor Kepala', 'Profesor'];
        $pendidikan = ['S2', 'S3'];

        for ($i = 1; $i <= $jumlah; $i++) {
            $p = $prodi[($i - 1) % $prodi->count()];
            $nidn = '07'.str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT);
            $jk = $i % 2 === 0 ? 'P' : 'L';
            $namaDepan = $generator->depan($jk);
            $gelar = $pendidikan[$i % count($pendidikan)] === 'S3' ? 'Dr. ' : '';

            Dosen::updateOrCreate(
                ['nidn' => $nidn],
                [
                    'nama' => $namaDepan.' '.$generator->belakang().', '.$gelar.'M.Kom.',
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
