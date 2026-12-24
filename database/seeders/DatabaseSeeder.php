<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Isi database dengan peran, pengguna demo, dan data contoh.
     */
    public function run(): void
    {
        $this->call([
            PeranDanPenggunaSeeder::class,
            FakultasSeeder::class,
            ProdiSeeder::class,
            TahunAkademikSeeder::class,
            DosenSeeder::class,
            MahasiswaSeeder::class,
            MataKuliahSeeder::class,
            AkunTerkaitSeeder::class,
            BatasNilaiSeeder::class,
            KurikulumSeeder::class,
            DosenWaliSeeder::class,
            KelasSeeder::class,
            KrsSeeder::class,
            AbsensiSeeder::class,
            NilaiSeeder::class,
            JenisTagihanSeeder::class,
            TarifTagihanSeeder::class,
            BeasiswaSeeder::class,
            TagihanSeeder::class,
            PembayaranKeuanganSeeder::class,
            AkuntansiSeeder::class,
            UnitKerjaSeeder::class,
            JabatanSeeder::class,
            PegawaiSeeder::class,
            PresensiPegawaiSeeder::class,
            JenisCutiSeeder::class,
            SaldoCutiSeeder::class,
            CutiSeeder::class,
            TarifHonorSeeder::class,
            PengaturanPerpustakaanSeeder::class,
            BukuSeeder::class,
            AnggotaPerpustakaanSeeder::class,
            PeminjamanSeeder::class,
            AsetSeeder::class,
            SuratSeeder::class,
            PengumumanSeeder::class,
            PengaturanPmbSeeder::class,
            GelombangPmbSeeder::class,
            JalurPmbSeeder::class,
            AkreditasiSeeder::class,
            PendaftaranPmbSeeder::class,
            SpmiSeeder::class,
            SpmiFleksibelSeeder::class,
            SiakadTahap1Seeder::class,
            MahasiswaPindahanSeeder::class,
            SkripsiYudisiumSeeder::class,
            MbkmRplBlokSeeder::class,
            CmsLandingSeeder::class,
        ]);
    }
}
