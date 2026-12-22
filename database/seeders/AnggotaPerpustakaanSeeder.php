<?php

namespace Database\Seeders;

use App\Models\AnggotaPerpustakaan;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pegawai;
use Illuminate\Database\Seeder;

class AnggotaPerpustakaanSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [];

        foreach (Mahasiswa::whereIn('nim', ['2023TI001', '2023TI002', '2023TI003', '2023SI001', '2022MJ001', '2022AK001'])->get() as $mahasiswa) {
            $daftar[] = ['tipe' => 'mahasiswa', 'mahasiswa_id' => $mahasiswa->id];
        }

        foreach (Dosen::orderBy('id')->limit(2)->get() as $dosen) {
            $daftar[] = ['tipe' => 'dosen', 'dosen_id' => $dosen->id];
        }

        $pegawai = Pegawai::where('nip', '198501012010011001')->first();
        if ($pegawai) {
            $daftar[] = ['tipe' => 'pegawai', 'pegawai_id' => $pegawai->id];
        }

        $urut = 1;

        foreach ($daftar as $item) {
            $id = $item[$item['tipe'].'_id'];

            $sudahAda = AnggotaPerpustakaan::query()
                ->where('tipe', $item['tipe'])
                ->where($item['tipe'].'_id', $id)
                ->exists();

            if ($sudahAda) {
                $urut++;

                continue;
            }

            AnggotaPerpustakaan::create([
                'nomor_anggota' => 'AGT-'.str_pad((string) $urut, 4, '0', STR_PAD_LEFT),
                'tipe' => $item['tipe'],
                'mahasiswa_id' => $item['mahasiswa_id'] ?? null,
                'dosen_id' => $item['dosen_id'] ?? null,
                'pegawai_id' => $item['pegawai_id'] ?? null,
                'aktif' => true,
                'status' => 'aktif',
                'tanggal_daftar' => now()->subMonths(6)->toDateString(),
                'masa_berlaku' => now()->addYears($item['tipe'] === 'mahasiswa' ? 4 : 5)->toDateString(),
            ]);

            $urut++;
        }
    }
}
