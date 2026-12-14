<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use Illuminate\Database\Seeder;

class NilaiSeeder extends Seeder
{
    public function run(): void
    {
        // Urutan nilai mengikuti komponen baku: Tugas, UTS, UAS, Praktik.
        $data = [
            '2023TI001' => ['TI201' => [85, 80, 90, 88], 'TI202' => [78, 75, 82, 80]],
            '2023TI002' => ['TI201' => [75, 70, 80, 78], 'TI202' => [70, 68, 75, 72]],
            '2023TI004' => ['TI201' => [60, 55, 65, 58], 'TI202' => [62, 60, 66, 64]],
            '2023SI001' => ['SI201' => [80, 78, 85, 82]],
            '2022MJ001' => ['MJ201' => [82, 80, 86, 84]],
            '2022AK001' => ['AK201' => [88, 85, 90, 89]],
        ];

        foreach ($data as $nim => $perMataKuliah) {
            $mahasiswa = Mahasiswa::where('nim', $nim)->first();

            if (! $mahasiswa) {
                continue;
            }

            foreach ($perMataKuliah as $kodeMk => $daftarNilai) {
                $kelas = Kelas::query()
                    ->whereHas('mataKuliah', fn ($query) => $query->where('kode', $kodeMk))
                    ->orderBy('id')
                    ->first();

                if (! $kelas) {
                    continue;
                }

                $komponen = $kelas->komponenNilai()->orderBy('id')->get();

                foreach ($komponen->values() as $index => $item) {
                    if (! isset($daftarNilai[$index])) {
                        continue;
                    }

                    Nilai::updateOrCreate(
                        ['komponen_nilai_id' => $item->id, 'mahasiswa_id' => $mahasiswa->id],
                        ['nilai' => $daftarNilai[$index]],
                    );
                }
            }
        }
    }
}
