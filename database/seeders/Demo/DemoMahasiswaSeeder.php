<?php

namespace Database\Seeders\Demo;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DemoMahasiswaSeeder extends Seeder
{
    public function run(): void
    {
        Role::findOrCreate('mahasiswa', 'web');

        $generator = new DemoNamaGenerator(20261228);
        $prodiList = Prodi::orderBy('id')->get();

        $buatNama = function (string $jk) use ($generator): string {
            return $generator->nama($jk);
        };

        // 1000 mahasiswa aktif: 25 per angkatan per prodi (2022-2025).
        foreach ($prodiList as $prodi) {
            $dosenWaliIds = Dosen::where('prodi_id', $prodi->id)
                ->where('status', 'aktif')
                ->pluck('id')
                ->all();

            for ($angkatan = 2022; $angkatan <= 2025; $angkatan++) {
                for ($urut = 1; $urut <= 25; $urut++) {
                    $nim = sprintf('%d%s%03d', $angkatan, $prodi->kode_prodi, $urut);
                    $jk = $urut % 2 === 0 ? 'P' : 'L';
                    $lahir = Carbon::create($angkatan - 18, ($urut % 12) + 1, ($urut % 27) + 1)->toDateString();
                    $wali = $dosenWaliIds === [] ? null : $dosenWaliIds[($urut - 1) % count($dosenWaliIds)];

                    Mahasiswa::updateOrCreate(
                        ['nim' => $nim],
                        [
                            'nama' => $buatNama($jk),
                            'prodi_id' => $prodi->id,
                            'angkatan' => $angkatan,
                            'jenis_kelamin' => $jk,
                            'tanggal_lahir' => $lahir,
                            'tanggal_masuk' => Carbon::create($angkatan, 9, 1)->toDateString(),
                            'no_hp' => '08'.str_pad((string) (100000000 + crc32($nim) % 900000000), 10, '0', STR_PAD_LEFT),
                            'email' => strtolower($nim).'@student.kampus.test',
                            'status' => 'aktif',
                            'dosen_wali_id' => $wali,
                        ],
                    );
                }
            }
        }

        // Sebagian cuti (di luar 1000 aktif).
        foreach ($prodiList as $prodi) {
            for ($i = 1; $i <= 10; $i++) {
                $angkatan = 2021 + ($i % 3);
                $urut = 100 + $i;
                $nim = sprintf('%d%s%03d', $angkatan, $prodi->kode_prodi, $urut);
                $jk = $i % 2 === 0 ? 'P' : 'L';
                $lahir = Carbon::create($angkatan - 18, ($i % 12) + 1, ($i % 27) + 1)->toDateString();

                Mahasiswa::updateOrCreate(
                    ['nim' => $nim],
                    [
                        'nama' => $buatNama($jk),
                        'prodi_id' => $prodi->id,
                        'angkatan' => $angkatan,
                        'jenis_kelamin' => $jk,
                        'tanggal_lahir' => $lahir,
                        'tanggal_masuk' => Carbon::create($angkatan, 9, 1)->toDateString(),
                        'no_hp' => '08'.str_pad((string) (200000000 + crc32($nim) % 800000000), 10, '0', STR_PAD_LEFT),
                        'email' => strtolower($nim).'@student.kampus.test',
                        'status' => 'cuti',
                    ],
                );
            }
        }

        // Alumni lulus: angkatan 2019-2021, ~15 per prodi per angkatan.
        foreach ($prodiList as $prodi) {
            for ($angkatan = 2019; $angkatan <= 2021; $angkatan++) {
                for ($i = 1; $i <= 15; $i++) {
                    $urut = 500 + ($angkatan - 2019) * 15 + $i;
                    $nim = sprintf('%d%s%03d', $angkatan, $prodi->kode_prodi, $urut);
                    $jk = $i % 2 === 0 ? 'P' : 'L';
                    $lahir = Carbon::create($angkatan - 18, ($i % 12) + 1, ($i % 27) + 1)->toDateString();

                    Mahasiswa::updateOrCreate(
                        ['nim' => $nim],
                        [
                            'nama' => $buatNama($jk),
                            'prodi_id' => $prodi->id,
                            'angkatan' => $angkatan,
                            'jenis_kelamin' => $jk,
                            'tanggal_lahir' => $lahir,
                            'tanggal_masuk' => Carbon::create($angkatan, 9, 1)->toDateString(),
                            'no_hp' => '08'.str_pad((string) (300000000 + crc32($nim) % 700000000), 10, '0', STR_PAD_LEFT),
                            'email' => strtolower($nim).'@student.kampus.test',
                            'status' => 'lulus',
                        ],
                    );
                }
            }
        }

        config(['hashing.bcrypt.rounds' => 4]);

        // Akun mahasiswa: sandi awal = tanggal lahir (ddmmyyyy).
        $role = Role::findOrCreate('mahasiswa', 'web');
        $tabelPeran = (string) config('permission.table_names.model_has_roles', 'model_has_roles');

        // Cache hash per sandi unik agar hashing tidak berulang.
        $cacheHash = [];
        $hashSandi = function (string $sandi) use (&$cacheHash): string {
            if (! isset($cacheHash[$sandi])) {
                $cacheHash[$sandi] = Hash::make($sandi, ['rounds' => 4]);
            }

            return $cacheHash[$sandi];
        };

        foreach (Mahasiswa::whereNull('user_id')->orderBy('id')->get()->chunk(200) as $kelompok) {
            $barisPengguna = [];

            foreach ($kelompok as $mahasiswa) {
                $barisPengguna[] = [
                    'name' => $mahasiswa->nama,
                    'email' => $mahasiswa->email,
                    'password' => $hashSandi($mahasiswa->tanggal_lahir->format('dmY')),
                    'email_verified_at' => now(),
                    'prodi_id' => $mahasiswa->prodi_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            User::insert($barisPengguna);

            $petaPengguna = User::whereIn('email', $kelompok->pluck('email')->all())
                ->pluck('id', 'email');

            $barisPeran = [];

            foreach ($kelompok as $mahasiswa) {
                $idPengguna = (int) $petaPengguna[$mahasiswa->email];
                $mahasiswa->update(['user_id' => $idPengguna]);

                $barisPeran[] = [
                    'role_id' => $role->id,
                    'model_type' => User::class,
                    'model_id' => $idPengguna,
                ];
            }

            DB::table($tabelPeran)->insert($barisPeran);
        }
    }
}
