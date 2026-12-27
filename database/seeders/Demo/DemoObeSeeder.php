<?php

namespace Database\Seeders\Demo;

use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\ObeCapaianCpmk;
use App\Models\ObeCpl;
use App\Models\ObeCplMataKuliah;
use App\Models\ObeCpmk;
use App\Models\ObeCpmkCpl;
use App\Models\ObeIndikator;
use App\Models\ObeProfilLulusan;
use App\Models\ObeRps;
use App\Models\ObeRpsPertemuan;
use App\Models\ObeSubCpmk;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoObeSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@kampus.test')->first() ?? User::first();
        $prodiList = Prodi::orderBy('id')->take(3)->get();

        foreach ($prodiList as $prodi) {
            $profil = ObeProfilLulusan::firstOrCreate(
                ['prodi_id' => $prodi->id, 'kode' => 'PL1'],
                ['nama' => 'Profil Lulusan '.$prodi->nama, 'deskripsi' => 'Lulusan mampu bekerja profesional.', 'urutan' => 1],
            );

            $cpl = ObeCpl::firstOrCreate(
                ['prodi_id' => $prodi->id, 'kode' => 'CPL1'],
                ['kategori' => 'Sikap', 'deskripsi' => 'Bertakwa dan berakhlak mulia.', 'urutan' => 1],
            );

            $mk = MataKuliah::where('prodi_id', $prodi->id)->first();
            if ($mk) {
                ObeCplMataKuliah::firstOrCreate(
                    ['cpl_id' => $cpl->id, 'mata_kuliah_id' => $mk->id],
                    ['bobot' => 20],
                );

                $cpmk = ObeCpmk::firstOrCreate(
                    ['mata_kuliah_id' => $mk->id, 'kode' => 'CPMK1'],
                    ['deskripsi' => 'Mahasiswa mampu memahami konsep dasar.', 'urutan' => 1],
                );

                ObeCpmkCpl::firstOrCreate(
                    ['cpmk_id' => $cpmk->id, 'cpl_id' => $cpl->id],
                    ['bobot' => 100],
                );

                $sub = ObeSubCpmk::firstOrCreate(
                    ['cpmk_id' => $cpmk->id, 'kode' => 'SUB1'],
                    ['deskripsi' => 'Sub capaian 1.', 'urutan' => 1],
                );

                $ind = ObeIndikator::firstOrCreate(
                    ['sub_cpmk_id' => $sub->id, 'kode' => 'IND1'],
                    ['deskripsi' => 'Indikator 1.', 'urutan' => 1],
                );

                $kelas = Kelas::where('mata_kuliah_id', $mk->id)->first();
                if ($kelas) {
                    $rps = ObeRps::firstOrCreate(
                        ['kelas_id' => $kelas->id],
                        [
                            'mata_kuliah_id' => $mk->id,
                            'tahun_akademik_id' => $kelas->tahun_akademik_id,
                            'dosen_id' => $kelas->dosen_id,
                            'judul' => 'RPS '.$mk->nama,
                            'deskripsi' => 'Rencana pembelajaran semester.',
                            'created_by' => $admin?->id,
                        ],
                    );

                    ObeRpsPertemuan::firstOrCreate(
                        ['rps_id' => $rps->id, 'minggu' => 1],
                        [
                            'sub_cpmk_id' => $sub->id,
                            'indikator_id' => $ind->id,
                            'materi' => 'Pengenalan',
                            'metode' => 'Ceramah',
                            'bentuk_penilaian' => 'Tugas',
                            'bobot' => 5,
                            'urutan' => 1,
                        ],
                    );

                    $mhsList = Mahasiswa::where('status', 'aktif')->take(5)->get();
                    foreach ($mhsList as $mhs) {
                        ObeCapaianCpmk::firstOrCreate(
                            ['kelas_id' => $kelas->id, 'mahasiswa_id' => $mhs->id, 'cpmk_id' => $cpmk->id],
                            ['nilai' => rand(60, 95), 'skala' => 'A-E'],
                        );
                    }
                }
            }
        }
    }
}
