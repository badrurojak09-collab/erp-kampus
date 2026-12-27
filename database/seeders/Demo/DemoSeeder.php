<?php

namespace Database\Seeders\Demo;

use Database\Seeders\AbsensiSeeder;
use Database\Seeders\AkreditasiSeeder;
use Database\Seeders\AkuntansiSeeder;
use Database\Seeders\AkunTerkaitSeeder;
use Database\Seeders\AnggotaPerpustakaanSeeder;
use Database\Seeders\AsetSeeder;
use Database\Seeders\BatasNilaiSeeder;
use Database\Seeders\BeasiswaSeeder;
use Database\Seeders\BukuSeeder;
use Database\Seeders\CmsLandingSeeder;
use Database\Seeders\CutiSeeder;
use Database\Seeders\DosenSeeder;
use Database\Seeders\DosenWaliSeeder;
use Database\Seeders\GelombangPmbSeeder;
use Database\Seeders\JabatanSeeder;
use Database\Seeders\JalurPmbSeeder;
use Database\Seeders\JenisCutiSeeder;
use Database\Seeders\JenisTagihanSeeder;
use Database\Seeders\KelasSeeder;
use Database\Seeders\KrsSeeder;
use Database\Seeders\KurikulumSeeder;
use Database\Seeders\MahasiswaPindahanSeeder;
use Database\Seeders\MahasiswaSeeder;
use Database\Seeders\MataKuliahSeeder;
use Database\Seeders\MbkmRplBlokSeeder;
use Database\Seeders\NilaiSeeder;
use Database\Seeders\PegawaiSeeder;
use Database\Seeders\PembayaranKeuanganSeeder;
use Database\Seeders\PeminjamanSeeder;
use Database\Seeders\PengaturanPerpustakaanSeeder;
use Database\Seeders\PengaturanPmbSeeder;
use Database\Seeders\PengumumanSeeder;
use Database\Seeders\PeranDanPenggunaSeeder;
use Database\Seeders\PresensiPegawaiSeeder;
use Database\Seeders\SaldoCutiSeeder;
use Database\Seeders\SiakadTahap1Seeder;
use Database\Seeders\SkripsiYudisiumSeeder;
use Database\Seeders\SpmiFleksibelSeeder;
use Database\Seeders\SpmiSeeder;
use Database\Seeders\SuratSeeder;
use Database\Seeders\TagihanSeeder;
use Database\Seeders\TahunAkademikSeeder;
use Database\Seeders\TarifHonorSeeder;
use Database\Seeders\TarifTagihanSeeder;
use Database\Seeders\UnitKerjaSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(array $stages = ['all']): void
    {
        // Hashing ringan untuk akun demo agar seed selesai cepat di shared hosting.
        config(['hashing.bcrypt.rounds' => 4]);

        $all = in_array('all', $stages, true);

        if ($all || in_array('master', $stages, true)) {
            $this->call(DemoProdiSeeder::class);
            $this->call(PeranDanPenggunaSeeder::class);
            $this->call(TahunAkademikSeeder::class);
            $this->call(DemoInstitusiSeeder::class);
            $this->call(DosenSeeder::class);
            $this->call(DemoDosenSeeder::class);
            $this->call(MataKuliahSeeder::class);
            $this->call(AkunTerkaitSeeder::class);
            $this->call(BatasNilaiSeeder::class);
            $this->call(KurikulumSeeder::class);
            $this->call(MahasiswaSeeder::class);
            $this->call(DemoMahasiswaSeeder::class);
            $this->call(DosenWaliSeeder::class);
            $this->call(KelasSeeder::class);
        }

        if ($all || in_array('akademik', $stages, true)) {
            $this->call(KrsSeeder::class);
            $this->call(AbsensiSeeder::class);
            $this->call(NilaiSeeder::class);
        }

        if ($all || in_array('lms', $stages, true)) {
            $this->call(DemoLmsSeeder::class);
        }

        if ($all || in_array('obe', $stages, true)) {
            $this->call(DemoObeSeeder::class);
        }

        if ($all || in_array('keuangan', $stages, true)) {
            $this->call(JenisTagihanSeeder::class);
            $this->call(TarifTagihanSeeder::class);
            $this->call(BeasiswaSeeder::class);
            $this->call(TagihanSeeder::class);
            $this->call(PembayaranKeuanganSeeder::class);
            $this->call(AkuntansiSeeder::class);
        }

        if ($all || in_array('sdm', $stages, true)) {
            $this->call(UnitKerjaSeeder::class);
            $this->call(JabatanSeeder::class);
            $this->call(PegawaiSeeder::class);
            $this->call(PresensiPegawaiSeeder::class);
            $this->call(JenisCutiSeeder::class);
            $this->call(SaldoCutiSeeder::class);
            $this->call(CutiSeeder::class);
            $this->call(TarifHonorSeeder::class);
        }

        if ($all || in_array('perpustakaan', $stages, true)) {
            $this->call(PengaturanPerpustakaanSeeder::class);
            $this->call(BukuSeeder::class);
            $this->call(AnggotaPerpustakaanSeeder::class);
            $this->call(PeminjamanSeeder::class);
        }

        if ($all || in_array('aset_surat', $stages, true)) {
            $this->call(AsetSeeder::class);
            $this->call(SuratSeeder::class);
            $this->call(PengumumanSeeder::class);
        }

        if ($all || in_array('perwalian', $stages, true)) {
            $this->call(DemoPerwalianSeeder::class);
        }

        if ($all || in_array('riwayat', $stages, true)) {
            $this->call(DemoRiwayatSeeder::class);
        }

        if ($all || in_array('repositori', $stages, true)) {
            $this->call(DemoRepositoriSeeder::class);
            $this->call(DemoCekKemiripanSeeder::class);
        }

        if ($all || in_array('pmb', $stages, true)) {
            $this->call(PengaturanPmbSeeder::class);
            $this->call(GelombangPmbSeeder::class);
            $this->call(JalurPmbSeeder::class);
            $this->call(AkreditasiSeeder::class);
            $this->call(DemoPmbSeeder::class);
        }

        if ($all || in_array('spmi', $stages, true)) {
            $this->call(SpmiSeeder::class);
            $this->call(SpmiFleksibelSeeder::class);
        }

        if ($all || in_array('tahap1', $stages, true)) {
            $this->call(SiakadTahap1Seeder::class);
            $this->call(MahasiswaPindahanSeeder::class);
            $this->call(SkripsiYudisiumSeeder::class);
            $this->call(MbkmRplBlokSeeder::class);
            $this->call(CmsLandingSeeder::class);
        }

        if ($all || in_array('wisuda', $stages, true)) {
            $this->call(DemoWisudaSeeder::class);
        }

        if ($all || in_array('enrich', $stages, true)) {
            $this->call(DemoEnrichmentSeeder::class);
        }
    }
}
