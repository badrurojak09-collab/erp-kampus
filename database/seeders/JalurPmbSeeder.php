<?php

namespace Database\Seeders;

use App\Models\JalurPmb;
use Illuminate\Database\Seeder;

class JalurPmbSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['kode' => 'REGULER', 'nama' => 'Reguler', 'biaya_pendaftaran' => 250000, 'keterangan' => 'Jalur reguler untuk semua lulusan SMA/SMK/sederajat.'],
            ['kode' => 'PRESTASI', 'nama' => 'Prestasi', 'biaya_pendaftaran' => 200000, 'keterangan' => 'Jalur prestasi akademik dan non-akademik dengan lampiran sertifikat.'],
            ['kode' => 'BEASISWA', 'nama' => 'Beasiswa', 'biaya_pendaftaran' => 150000, 'keterangan' => 'Jalur beasiswa bagi calon dengan prestasi atau kondisi ekonomi tertentu.'],
            ['kode' => 'TRANSFER', 'nama' => 'Transfer', 'biaya_pendaftaran' => 300000, 'keterangan' => 'Jalur pindahan dari perguruan tinggi lain.'],
        ];

        foreach ($data as $jalur) {
            JalurPmb::updateOrCreate(
                ['kode' => $jalur['kode']],
                array_merge(['is_aktif' => true], $jalur),
            );
        }
    }
}
