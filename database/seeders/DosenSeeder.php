<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Prodi;
use App\Models\User;
use App\Services\AkunDosenService;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DosenSeeder extends Seeder
{
    public function run(): void
    {
        config(['hashing.bcrypt.rounds' => 4]);

        $data = [
            ['nidn' => '0512038501', 'nama' => 'Dr. Budi Santoso, S.Kom., M.Kom.', 'prodi' => 'TI', 'jabatan' => 'Lektor Kepala', 'pendidikan' => 'S3', 'tanggal_lahir' => '1985-03-05'],
            ['nidn' => '0521069002', 'nama' => 'Siti Nurhaliza, S.T., M.T.', 'prodi' => 'TI', 'jabatan' => 'Lektor', 'pendidikan' => 'S2', 'tanggal_lahir' => '1990-06-21'],
            ['nidn' => '0508128803', 'nama' => 'Ir. Agus Prasetyo, M.T.', 'prodi' => 'SI', 'jabatan' => 'Lektor Kepala', 'pendidikan' => 'S2', 'tanggal_lahir' => '1988-12-08'],
            ['nidn' => '0515048904', 'nama' => 'Dewi Lestari, S.Kom., M.Kom.', 'prodi' => 'SI', 'jabatan' => 'Asisten Ahli', 'pendidikan' => 'S2', 'tanggal_lahir' => '1989-04-15'],
            ['nidn' => '0507037805', 'nama' => 'Dr. Hendra Gunawan, S.E., M.M.', 'prodi' => 'MJ', 'jabatan' => 'Guru Besar', 'pendidikan' => 'S3', 'tanggal_lahir' => '1978-03-07'],
            ['nidn' => '0522058606', 'nama' => 'Rina Wulandari, S.E., M.Sc.', 'prodi' => 'MJ', 'jabatan' => 'Lektor', 'pendidikan' => 'S2', 'tanggal_lahir' => '1986-05-22'],
            ['nidn' => '0509079107', 'nama' => 'Dr. Slamet Riyadi, S.E., M.Si., Ak.', 'prodi' => 'AK', 'jabatan' => 'Lektor Kepala', 'pendidikan' => 'S3', 'tanggal_lahir' => '1991-09-05'],
            ['nidn' => '0518089208', 'nama' => 'Nur Aisyah, S.E., M.Ak.', 'prodi' => 'AK', 'jabatan' => 'Asisten Ahli', 'pendidikan' => 'S2', 'tanggal_lahir' => '1992-08-18'],
        ];

        $service = app(AkunDosenService::class);
        $akunDemo = User::where('email', 'dosen@kampus.test')->first();

        foreach ($data as $index => $baris) {
            $prodi = Prodi::where('kode_prodi', $baris['prodi'])->firstOrFail();

            $dosen = Dosen::updateOrCreate(
                ['nidn' => $baris['nidn']],
                [
                    'nama' => $baris['nama'],
                    'tanggal_lahir' => $baris['tanggal_lahir'],
                    'prodi_id' => $prodi->id,
                    'jabatan_akademik' => $baris['jabatan'],
                    'pendidikan_terakhir' => $baris['pendidikan'],
                    'status' => 'aktif',
                ],
            );

            if ($dosen->user_id !== null) {
                continue;
            }

            if ($index === 0 && $akunDemo !== null && $akunDemo->dosen === null) {
                Role::findOrCreate('dosen', 'web');
                $akunDemo->assignRole('dosen');
                $dosen->update(['user_id' => $akunDemo->id]);

                continue;
            }

            $service->pastikanAkun($dosen);
        }
    }
}
