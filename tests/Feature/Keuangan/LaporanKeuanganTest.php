<?php

namespace Tests\Feature\Keuangan;

use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Tagihan;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class LaporanKeuanganTest extends TestCase
{
    use MembuatDataKeuangan;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodiTi;

    private Prodi $prodiSi;

    private TahunAkademik $tahun;

    private User $admin;

    private Mahasiswa $andi;

    private Mahasiswa $citra;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodiTi = $this->buatProdi('TI');
        $this->prodiSi = $this->buatProdi('SI');
        $this->tahun = $this->buatTahunAkademik();
        $this->admin = $this->adminKeuangan();
        $this->andi = $this->buatMahasiswa($this->prodiTi, ['nim' => '2023TI001', 'nama' => 'Andi']);
        $this->citra = $this->buatMahasiswa($this->prodiSi, ['nim' => '2023SI001', 'nama' => 'Citra']);
    }

    private function bayar(Tagihan $tagihan, float $nominal, string $tanggal): void
    {
        $service = app(PembayaranService::class);
        $bayar = $service->catat($tagihan, [
            'nomor_referensi' => 'TRX-'.$tagihan->id.'-'.$nominal,
            'metode' => 'transfer',
            'tanggal_bayar' => $tanggal,
            'nominal' => $nominal,
        ]);
        $service->verifikasi($bayar, $this->admin);
    }

    public function test_halaman_laporan_menampilkan_penerimaan_dan_tunggakan(): void
    {
        $jenis = $this->buatJenisTagihan('SPP');
        $tagihanAndi = $this->buatTagihan($this->andi, $this->tahun, $jenis, 1000000);
        $tagihanCitra = $this->buatTagihan($this->citra, $this->tahun, $jenis, 800000);

        $this->bayar($tagihanAndi, 1000000, now()->startOfMonth()->toDateString());
        $this->bayar($tagihanCitra, 300000, now()->startOfMonth()->toDateString());

        $this->actingAs($this->admin)
            ->get(route('keuangan.laporan.index'))
            ->assertOk()
            ->assertSee('Program Studi TI')
            ->assertSee('1.000.000')
            ->assertSee('500.000');
    }

    public function test_csv_penerimaan_berisi_data_terverifikasi(): void
    {
        $jenis = $this->buatJenisTagihan('SPP');
        $tagihan = $this->buatTagihan($this->andi, $this->tahun, $jenis, 1000000);
        $this->bayar($tagihan, 1000000, now()->toDateString());

        $respons = $this->actingAs($this->admin)->get(route('keuangan.laporan.csv'));

        $respons->assertOk();
        $respons->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $isi = $respons->streamedContent();
        $this->assertStringContainsString('Nomor Kuitansi', $isi);
        $this->assertStringContainsString('2023TI001', $isi);
        $this->assertStringContainsString('1.000.000,00', $isi);
    }

    public function test_filter_prodi_membatasi_laporan(): void
    {
        $jenis = $this->buatJenisTagihan('SPP');
        $tagihanAndi = $this->buatTagihan($this->andi, $this->tahun, $jenis, 1000000);
        $tagihanCitra = $this->buatTagihan($this->citra, $this->tahun, $jenis, 800000);
        $this->bayar($tagihanAndi, 1000000, now()->toDateString());
        $this->bayar($tagihanCitra, 800000, now()->toDateString());

        $respons = $this->actingAs($this->admin)->get(route('keuangan.laporan.csv', [
            'prodi_id' => $this->prodiTi->id,
            'dari' => now()->startOfYear()->toDateString(),
            'sampai' => now()->toDateString(),
        ]));

        $isi = $respons->streamedContent();
        $this->assertStringContainsString('2023TI001', $isi);
        $this->assertStringNotContainsString('2023SI001', $isi);
    }

    public function test_csv_tunggakan_berisi_sisa_tagihan(): void
    {
        $jenis = $this->buatJenisTagihan('SPP');
        $tagihan = $this->buatTagihan($this->andi, $this->tahun, $jenis, 1000000);
        $this->bayar($tagihan, 250000, now()->toDateString());

        $respons = $this->actingAs($this->admin)->get(route('keuangan.laporan.tunggakan-csv'));

        $respons->assertOk();
        $isi = $respons->streamedContent();
        $this->assertStringContainsString('2023TI001', $isi);
        $this->assertStringContainsString('750.000,00', $isi);
    }

    public function test_operator_hanya_melihat_data_prodinyas(): void
    {
        $jenis = $this->buatJenisTagihan('SPP');
        $tagihanAndi = $this->buatTagihan($this->andi, $this->tahun, $jenis, 1000000);
        $this->bayar($tagihanAndi, 1000000, now()->toDateString());

        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $this->prodiSi->id]);

        $this->actingAs($operator)
            ->get(route('keuangan.laporan.index'))
            ->assertOk()
            ->assertSee('Sistem Informasi')
            ->assertDontSee('Teknik Informatika');
    }

    public function test_mahasiswa_tidak_dapat_membuka_laporan(): void
    {
        $akun = $this->akunUntukMahasiswa($this->andi);

        $this->actingAs($akun)
            ->get(route('keuangan.laporan.index'))
            ->assertForbidden();

        $this->actingAs($akun)
            ->get(route('keuangan.laporan.csv'))
            ->assertForbidden();
    }
}
