<?php

namespace Tests\Feature\Keuangan;

use App\Models\AuditLog;
use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\Prodi;
use App\Models\Tagihan;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\KeuanganService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class HitungUlangTagihanTest extends TestCase
{
    use MembuatDataKeuangan;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private TahunAkademik $tahun;

    private User $admin;

    private Mahasiswa $mhs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi('TI');
        $this->tahun = $this->buatTahunAkademik();
        $this->admin = $this->adminKeuangan();
        $this->mhs = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI001', 'nama' => 'Andi']);
    }

    public function test_hitung_ulang_nominal_zero_dengan_tarif_terbaru(): void
    {
        $jenis = $this->buatJenisTagihan();
        $this->buatTarif($jenis, 4500000, $this->prodi, 2023);

        $tagihan = $this->buatTagihan($this->mhs, $this->tahun, $jenis, 0);

        $hasil = app(KeuanganService::class)->hitungUlangNominal($tagihan);

        $this->assertTrue($hasil);
        $this->assertEquals(4500000, (float) $tagihan->fresh()->nominal);
    }

    public function test_hitung_ulang_tidak_menimpa_nominal_lebih_dari_zero(): void
    {
        $jenis = $this->buatJenisTagihan();
        $this->buatTarif($jenis, 4500000, $this->prodi, 2023);

        $tagihan = $this->buatTagihan($this->mhs, $this->tahun, $jenis, 3000000);

        $hasil = app(KeuanganService::class)->hitungUlangNominal($tagihan);

        $this->assertFalse($hasil);
        $this->assertEquals(3000000, (float) $tagihan->fresh()->nominal);
    }

    public function test_hitung_ulang_tidak_menimpa_jika_ada_pembayaran(): void
    {
        $jenis = $this->buatJenisTagihan();
        $this->buatTarif($jenis, 4500000, $this->prodi, 2023);

        $tagihan = $this->buatTagihan($this->mhs, $this->tahun, $jenis, 0);
        Pembayaran::create([
            'tagihan_id' => $tagihan->id,
            'nomor_referensi' => 'TRX-001',
            'metode' => 'tunai',
            'tanggal_bayar' => now()->toDateString(),
            'nominal' => 1000,
            'status' => 'menunggu',
        ]);

        $hasil = app(KeuanganService::class)->hitungUlangNominal($tagihan);

        $this->assertFalse($hasil);
        $this->assertEquals(0, (float) $tagihan->fresh()->nominal);
    }

    public function test_hitung_ulang_tetap_zero_jika_belum_ada_tarif(): void
    {
        $jenis = $this->buatJenisTagihan();

        $tagihan = $this->buatTagihan($this->mhs, $this->tahun, $jenis, 0);

        $hasil = app(KeuanganService::class)->hitungUlangNominal($tagihan);

        $this->assertFalse($hasil);
        $this->assertEquals(0, (float) $tagihan->fresh()->nominal);
    }

    public function test_hitung_ulang_massal_melaporkan_jumlah(): void
    {
        $jenis = $this->buatJenisTagihan();
        $this->buatTarif($jenis, 4500000, $this->prodi, 2023);

        $mhs2 = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI002', 'nama' => 'Rina']);
        $t1 = $this->buatTagihan($this->mhs, $this->tahun, $jenis, 0);
        $t2 = $this->buatTagihan($mhs2, $this->tahun, $jenis, 0);

        // tagihan dengan pembayaran (harus dilewati)
        $t3 = $this->buatTagihan($this->buatMahasiswa($this->prodi, ['nim' => '2023TI003', 'nama' => 'Budi']), $this->tahun, $jenis, 0);
        Pembayaran::create([
            'tagihan_id' => $t3->id,
            'nomor_referensi' => 'TRX-002',
            'metode' => 'tunai',
            'tanggal_bayar' => now()->toDateString(),
            'nominal' => 1000,
            'status' => 'menunggu',
        ]);

        // tagihan tanpa tarif (jenis lain)
        $jenis2 = $this->buatJenisTagihan('UKT');
        $t4 = $this->buatTagihan($this->buatMahasiswa($this->prodi, ['nim' => '2023TI004', 'nama' => 'Sari']), $this->tahun, $jenis2, 0);

        $hasil = app(KeuanganService::class)->hitungUlangTagihanNol($this->tahun, $jenis);

        $this->assertSame(2, $hasil['diperbarui']);
        $this->assertSame(1, $hasil['dilewati']);
        $this->assertEquals(4500000, (float) $t1->fresh()->nominal);
        $this->assertEquals(4500000, (float) $t2->fresh()->nominal);
        $this->assertEquals(0, (float) $t3->fresh()->nominal);
    }

    public function test_edit_nominal_manual_mencatat_audit(): void
    {
        $jenis = $this->buatJenisTagihan();
        $tagihan = $this->buatTagihan($this->mhs, $this->tahun, $jenis, 500000);

        $this->actingAs($this->admin)
            ->put(route('keuangan.tagihan.update-nominal', $tagihan), ['nominal' => 650000])
            ->assertRedirect();

        $this->assertEquals(650000, (float) $tagihan->fresh()->nominal);

        $log = AuditLog::where('aksi', 'tagihan.nominal_diubah')->firstOrFail();
        $this->assertEquals(500000, (float) $log->data_lama['nominal']);
        $this->assertEquals(650000, (float) $log->data_baru['nominal']);
    }

    public function test_edit_nominal_ditolak_untuk_non_admin(): void
    {
        $jenis = $this->buatJenisTagihan();
        $tagihan = $this->buatTagihan($this->mhs, $this->tahun, $jenis, 500000);

        $mahasiswaUser = $this->akunUntukMahasiswa($this->mhs);
        $this->actingAs($mahasiswaUser)
            ->put(route('keuangan.tagihan.update-nominal', $tagihan), ['nominal' => 650000])
            ->assertForbidden();

        $this->assertEquals(500000, (float) $tagihan->fresh()->nominal);
    }

    public function test_hitung_ulang_via_route(): void
    {
        $jenis = $this->buatJenisTagihan();
        $this->buatTarif($jenis, 4500000, $this->prodi, 2023);
        $tagihan = $this->buatTagihan($this->mhs, $this->tahun, $jenis, 0);

        $this->actingAs($this->admin)
            ->post(route('keuangan.tagihan.hitung-ulang', $tagihan))
            ->assertRedirect();

        $this->assertEquals(4500000, (float) $tagihan->fresh()->nominal);
    }

    public function test_hitung_ulang_massal_via_route(): void
    {
        $jenis = $this->buatJenisTagihan();
        $this->buatTarif($jenis, 4500000, $this->prodi, 2023);
        $this->buatTagihan($this->mhs, $this->tahun, $jenis, 0);

        $this->actingAs($this->admin)
            ->post(route('keuangan.tagihan.hitung-ulang-nol'), [
                'tahun_akademik_id' => $this->tahun->id,
                'jenis_tagihan_id' => $jenis->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertEquals(4500000, (float) Tagihan::first()->nominal);
    }
}
