<?php

namespace Database\Seeders\Demo;

use App\Models\Jabatan;
use App\Models\Mahasiswa;
use App\Models\Pegawai;
use App\Models\RiwayatJabatan;
use App\Models\RiwayatPendidikan;
use App\Models\RiwayatStatusMahasiswa;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoRiwayatSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@kampus.test')->first() ?? User::first();
        $pegawaiList = Pegawai::orderBy('id')->take(10)->get();
        $jabatanList = Jabatan::orderBy('id')->get();
        $unitList = UnitKerja::orderBy('id')->get();

        foreach ($pegawaiList as $pgw) {
            if ($jabatanList->isNotEmpty() && $unitList->isNotEmpty()) {
                RiwayatJabatan::firstOrCreate(
                    ['pegawai_id' => $pgw->id, 'tanggal_mulai' => '2023-01-01'],
                    [
                        'jabatan_id' => $jabatanList->first()->id,
                        'unit_kerja_id' => $unitList->first()->id,
                        'tanggal_selesai' => null,
                    ],
                );
            }
            RiwayatPendidikan::firstOrCreate(
                ['pegawai_id' => $pgw->id, 'jenjang' => 'S2'],
                [
                    'jurusan' => 'Manajemen Pendidikan',
                    'institusi' => 'Universitas Contoh',
                    'tahun_lulus' => 2020,
                ],
            );
        }

        // Riwayat status mahasiswa untuk yang cuti/lulus
        $mhsList = Mahasiswa::whereIn('status', ['cuti', 'lulus'])->take(30)->get();
        foreach ($mhsList as $mhs) {
            RiwayatStatusMahasiswa::firstOrCreate(
                ['mahasiswa_id' => $mhs->id, 'status' => $mhs->status],
                [
                    'tanggal_mulai' => $mhs->tanggal_masuk ?? now()->subYears(2)->toDateString(),
                    'tanggal_selesai' => $mhs->status === 'lulus' ? now()->toDateString() : null,
                    'alasan' => 'Demo status '.$mhs->status,
                    'user_id' => $admin?->id,
                ],
            );
        }
    }
}
