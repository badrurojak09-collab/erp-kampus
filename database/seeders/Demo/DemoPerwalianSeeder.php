<?php

namespace Database\Seeders\Demo;

use App\Models\CatatanPerwalian;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoPerwalianSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@kampus.test')->first() ?? User::first();
        $mhsList = Mahasiswa::where('status', 'aktif')->take(20)->get();

        foreach ($mhsList as $mhs) {
            $dosenWali = $mhs->dosen_wali_id
                ? Dosen::find($mhs->dosen_wali_id)
                : Dosen::where('prodi_id', $mhs->prodi_id)->first();

            CatatanPerwalian::firstOrCreate(
                ['mahasiswa_id' => $mhs->id, 'judul' => 'Catatan Perwalian '.$mhs->nama],
                [
                    'dosen_wali_id' => $dosenWali?->id,
                    'tanggal' => now()->subDays(rand(1, 30))->toDateString(),
                    'jenis' => 'akademik',
                    'isi' => 'Mahasiswa berkonsultasi terkait KRS dan rencana studi.',
                    'status_tindak_lanjut' => 'selesai',
                    'is_pertemuan' => true,
                    'mahasiswa_hadir' => true,
                    'hasil_pertemuan' => 'Disetujui mengambil 20 SKS.',
                    'dibuat_oleh_id' => $admin?->id,
                ],
            );
        }
    }
}
