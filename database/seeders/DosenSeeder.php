<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\Prodi;
use Illuminate\Database\Seeder;

class DosenSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['nidn' => '0512038501', 'nama' => 'Dr. Budi Santoso, S.Kom., M.Kom.', 'prodi' => 'TI', 'jabatan' => 'Lektor Kepala', 'pendidikan' => 'S3'],
            ['nidn' => '0521069002', 'nama' => 'Siti Nurhaliza, S.T., M.T.', 'prodi' => 'TI', 'jabatan' => 'Lektor', 'pendidikan' => 'S2'],
            ['nidn' => '0508128803', 'nama' => 'Ir. Agus Prasetyo, M.T.', 'prodi' => 'SI', 'jabatan' => 'Lektor Kepala', 'pendidikan' => 'S2'],
            ['nidn' => '0515048904', 'nama' => 'Dewi Lestari, S.Kom., M.Kom.', 'prodi' => 'SI', 'jabatan' => 'Asisten Ahli', 'pendidikan' => 'S2'],
            ['nidn' => '0507037805', 'nama' => 'Dr. Hendra Gunawan, S.E., M.M.', 'prodi' => 'MJ', 'jabatan' => 'Guru Besar', 'pendidikan' => 'S3'],
            ['nidn' => '0522058606', 'nama' => 'Rina Wulandari, S.E., M.Sc.', 'prodi' => 'MJ', 'jabatan' => 'Lektor', 'pendidikan' => 'S2'],
            ['nidn' => '0509079107', 'nama' => 'Dr. Slamet Riyadi, S.E., M.Si., Ak.', 'prodi' => 'AK', 'jabatan' => 'Lektor Kepala', 'pendidikan' => 'S3'],
            ['nidn' => '0518089208', 'nama' => 'Nur Aisyah, S.E., M.Ak.', 'prodi' => 'AK', 'jabatan' => 'Asisten Ahli', 'pendidikan' => 'S2'],
        ];

        foreach ($data as $baris) {
            $prodi = Prodi::where('kode_prodi', $baris['prodi'])->firstOrFail();

            Dosen::updateOrCreate(
                ['nidn' => $baris['nidn']],
                [
                    'nama' => $baris['nama'],
                    'prodi_id' => $prodi->id,
                    'jabatan_akademik' => $baris['jabatan'],
                    'pendidikan_terakhir' => $baris['pendidikan'],
                    'status' => 'aktif',
                ],
            );
        }
    }
}
