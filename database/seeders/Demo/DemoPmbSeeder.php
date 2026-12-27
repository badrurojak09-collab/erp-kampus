<?php

namespace Database\Seeders\Demo;

use App\Models\GelombangPmb;
use App\Models\JalurPmb;
use App\Models\Prodi;
use App\Services\PmbService;
use Faker\Factory as FakerFactory;
use Illuminate\Database\Seeder;

class DemoPmbSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(PmbService::class);
        $gelombang = GelombangPmb::orderBy('id')->first();
        if ($gelombang) {
            $gelombang->update(['kuota' => 300, 'daya_tampung' => 10]);
        }
        $faker = FakerFactory::create('id_ID');
        $jalur = JalurPmb::orderBy('id')->get();
        $prodi = Prodi::orderBy('id')->get();

        if (! $gelombang || $jalur->isEmpty() || $prodi->isEmpty()) {
            return;
        }

        $daftar = [];

        for ($i = 1; $i <= 200; $i++) {
            $jk = $i % 2 === 0 ? 'P' : 'L';
            $namaDepan = $jk === 'L' ? $faker->firstNameMale() : $faker->firstNameFemale();
            $nama = $namaDepan.' '.$faker->lastName();
            $p1 = $prodi[($i - 1) % $prodi->count()];
            $p2 = $prodi[$i % $prodi->count()];
            $j = $jalur[($i - 1) % $jalur->count()];

            $pendaftaran = $service->daftar([
                'gelombang_id' => $gelombang->id,
                'jalur_id' => $j->id,
                'prodi_pilihan_1_id' => $p1->id,
                'prodi_pilihan_2_id' => $p2->id,
                'nama' => $nama,
                'nik' => '327301'.str_pad((string) (100000 + $i), 10, '0', STR_PAD_LEFT),
                'nisn' => '009876'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'jenis_kelamin' => $jk,
                'tanggal_lahir' => now()->subYears(17 + ($i % 3))->subDays($i)->toDateString(),
                'asal_sekolah' => 'SMA Negeri '.(($i % 8) + 1).' Contoh',
                'jurusan_sekolah' => 'IPA',
                'kota' => 'Kota Contoh',
                'nama_orang_tua' => ($jk === 'L' ? $faker->firstNameMale() : $faker->firstNameFemale()).' '.$faker->lastName(),
                'kontak_orang_tua' => '0812'.str_pad((string) (1000000 + $i), 7, '0', STR_PAD_LEFT),
                'alamat' => 'Jl. Contoh No. '.$i.', Kota Contoh',
                'email' => 'calon.demo.'.$i.'@pmb.test',
                'telepon' => '0813'.str_pad((string) (2000000 + $i), 7, '0', STR_PAD_LEFT),
            ]);

            $daftar[$i] = $pendaftaran;

            if ($i <= 150) {
                $service->verifikasi($pendaftaran);
            }

            if ($i <= 100) {
                $service->simpanSkor($pendaftaran, 70 + ($i % 25), 65 + ($i % 30));
            }
        }

        $service->hitungPeringkat($gelombang);
        $service->tetapkanStatus($gelombang);
    }
}
