<?php

namespace Database\Seeders;

use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Models\Prodi;
use Illuminate\Database\Seeder;

class KurikulumSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Prodi::all() as $prodi) {
            $kurikulum = Kurikulum::updateOrCreate(
                ['prodi_id' => $prodi->id, 'nama' => 'Kurikulum 2023'],
                ['tahun_mulai' => 2023, 'is_aktif' => true],
            );

            MataKuliah::where('prodi_id', $prodi->id)->update(['kurikulum_id' => $kurikulum->id]);
        }

        $petaPrasyarat = [
            'TI201' => ['TI102'],
            'TI301' => ['TI201', 'TI202'],
            'SI201' => ['SI101'],
            'SI301' => ['SI201'],
            'MJ201' => ['MJ101'],
            'AK201' => ['AK101'],
            'AK301' => ['AK201'],
        ];

        foreach ($petaPrasyarat as $kode => $daftarPrasyarat) {
            $mataKuliah = MataKuliah::where('kode', $kode)->first();

            if (! $mataKuliah) {
                continue;
            }

            $ids = MataKuliah::whereIn('kode', $daftarPrasyarat)->pluck('id')->all();
            $mataKuliah->prasyarat()->sync($ids);
        }
    }
}
