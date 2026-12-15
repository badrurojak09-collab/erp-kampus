<?php

namespace Tests\Feature\Pmb;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataPmb;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class LaporanPddiktiTest extends TestCase
{
    use MembuatDataPmb;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->pengguna('admin_pmb');
    }

    public function test_halaman_laporan_menampilkan_ringkasan_dan_data_prodi(): void
    {
        $prodi = $this->buatProdi('TI');
        $this->buatMahasiswa($prodi, ['nama' => 'Mahasiswa Laporan']);
        $this->buatDosen($prodi, '0512038501');
        $this->buatAkreditasiProdi($prodi, ['peringkat' => 'Baik Sekali', 'lembaga' => 'LAM-INFOKOM']);

        $this->actingAs($this->admin)
            ->get(route('pmb.laporan.index'))
            ->assertOk()
            ->assertSee('Laporan PDDikti')
            ->assertSee($prodi->nama)
            ->assertSee('Baik Sekali (LAM-INFOKOM)', false)
            ->assertSee(route('pmb.laporan.mahasiswa-csv'), false)
            ->assertSee(route('pmb.laporan.dosen-csv'), false)
            ->assertSee(route('pmb.laporan.prodi-csv'), false);
    }

    public function test_unduh_csv_data_mahasiswa(): void
    {
        $prodi = $this->buatProdi('TI');
        $mahasiswa = $this->buatMahasiswa($prodi, ['nama' => 'Budi Santoso']);
        $mahasiswa->update(['tanggal_masuk' => '2023-08-01']);

        $response = $this->actingAs($this->admin)->get(route('pmb.laporan.mahasiswa-csv'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));
        $this->assertStringContainsString('pddikti-data-mahasiswa.csv', (string) $response->headers->get('content-disposition'));

        $baris = $this->parseCsv($response->streamedContent());

        $this->assertSame(['NIM', 'Nama', 'Program Studi', 'Angkatan', 'Status', 'Tanggal Masuk'], $baris[0]);
        $this->assertCount(2, $baris);
        $this->assertSame($mahasiswa->nim, $baris[1][0]);
        $this->assertSame('Budi Santoso', $baris[1][1]);
        $this->assertSame($prodi->nama_lengkap, $baris[1][2]);
        $this->assertSame('2023', $baris[1][3]);
        $this->assertSame('Aktif', $baris[1][4]);
        $this->assertSame('2023-08-01', $baris[1][5]);
    }

    public function test_unduh_csv_data_dosen_dan_prodi(): void
    {
        $prodi = $this->buatProdi('TI');
        $dosen = $this->buatDosen($prodi, '0512038501');
        $prodiSi = $this->buatProdi('SI');
        $this->buatAkreditasiProdi($prodi, ['peringkat' => 'Unggul', 'lembaga' => 'BAN-PT']);

        $responseDosen = $this->actingAs($this->admin)->get(route('pmb.laporan.dosen-csv'));
        $responseDosen->assertOk();
        $this->assertStringContainsString('pddikti-data-dosen.csv', (string) $responseDosen->headers->get('content-disposition'));

        $barisDosen = $this->parseCsv($responseDosen->streamedContent());
        $this->assertSame(['NIDN', 'Nama', 'Program Studi', 'Status'], $barisDosen[0]);
        $this->assertSame('0512038501', $barisDosen[1][0]);
        $this->assertSame($dosen->nama, $barisDosen[1][1]);
        $this->assertSame($prodi->nama_lengkap, $barisDosen[1][2]);

        $responseProdi = $this->actingAs($this->admin)->get(route('pmb.laporan.prodi-csv'));
        $responseProdi->assertOk();
        $this->assertStringContainsString('pddikti-data-prodi.csv', (string) $responseProdi->headers->get('content-disposition'));

        $barisProdi = $this->parseCsv($responseProdi->streamedContent());
        $this->assertSame(['Nama Program Studi', 'Jenjang', 'Akreditasi'], $barisProdi[0]);
        $this->assertCount(3, $barisProdi);

        $peta = collect(array_slice($barisProdi, 1))->keyBy(0);
        $this->assertSame([$prodi->nama, 'S1', 'Unggul (BAN-PT)'], $peta[$prodi->nama]);
        $this->assertSame([$prodiSi->nama, 'S1', '-'], $peta[$prodiSi->nama]);
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function parseCsv(string $konten): array
    {
        $konten = preg_replace('/^\xEF\xBB\xBF/', '', $konten);
        $konten = trim((string) $konten);

        return array_map(
            fn (string $baris) => str_getcsv($baris, ',', '"', '\\'),
            preg_split('/\r\n|\n|\r/', $konten) ?: [],
        );
    }
}
