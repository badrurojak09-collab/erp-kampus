<?php

namespace Tests\Feature\Keuangan;

use App\Models\Kuitansi;
use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\Prodi;
use App\Models\Tagihan;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class PembayaranKuitansiTest extends TestCase
{
    use MembuatDataKeuangan;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private TahunAkademik $tahun;

    private User $admin;

    private Mahasiswa $mahasiswa;

    private Tagihan $tagihan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi();
        $this->tahun = $this->buatTahunAkademik();
        $this->admin = $this->adminKeuangan();
        $this->mahasiswa = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI001']);
        $this->tagihan = $this->buatTagihan(
            $this->mahasiswa,
            $this->tahun,
            $this->buatJenisTagihan(),
            1000000,
        );
    }

    private function catat(float $nominal, array $data = []): Pembayaran
    {
        $this->actingAs($this->admin)->post(route('keuangan.pembayaran.store', $this->tagihan), array_merge([
            'nomor_referensi' => 'TRX-001',
            'metode' => 'transfer',
            'tanggal_bayar' => now()->toDateString(),
            'nominal' => $nominal,
        ], $data))->assertSessionHasNoErrors();

        return Pembayaran::latest('id')->firstOrFail();
    }

    public function test_cicilan_mengubah_status_tagihan_dan_membuat_kuitansi(): void
    {
        $bayar = $this->catat(400000);

        $this->assertSame('menunggu', $bayar->status);
        $this->assertSame('belum_bayar', $this->tagihan->fresh()->status);

        $this->actingAs($this->admin)
            ->post(route('keuangan.pembayaran.verifikasi', $bayar))
            ->assertRedirect();

        $this->tagihan->refresh();
        $this->assertSame('sebagian', $this->tagihan->status);
        $this->assertSame('terverifikasi', $bayar->fresh()->status);
        $this->assertSame(1, Kuitansi::count());

        $kedua = $this->catat(600000, ['nomor_referensi' => 'TRX-002']);

        $this->actingAs($this->admin)->post(route('keuangan.pembayaran.verifikasi', $kedua));

        $this->assertSame('lunas', $this->tagihan->fresh()->status);
        $this->assertSame(2, Kuitansi::count());
    }

    public function test_nomor_kuitansi_berurutan_per_tahun(): void
    {
        $tagihanKedua = $this->buatTagihan($this->mahasiswa, $this->tahun, $this->buatJenisTagihan('PRAK'), 500000);

        $bayarPertama = $this->catat(1000000, ['nomor_referensi' => 'TRX-A', 'tanggal_bayar' => '2026-12-01']);
        $this->actingAs($this->admin)->post(route('keuangan.pembayaran.verifikasi', $bayarPertama));

        $this->actingAs($this->admin)->post(route('keuangan.pembayaran.store', $tagihanKedua), [
            'nomor_referensi' => 'TRX-B',
            'metode' => 'va',
            'tanggal_bayar' => '2026-12-02',
            'nominal' => 500000,
        ]);
        $bayarKedua = Pembayaran::where('nomor_referensi', 'TRX-B')->firstOrFail();
        $this->actingAs($this->admin)->post(route('keuangan.pembayaran.verifikasi', $bayarKedua));

        $this->assertDatabaseHas('kuitansi', ['nomor' => 'KW/2026/0001', 'nomor_urut' => 1]);
        $this->assertDatabaseHas('kuitansi', ['nomor' => 'KW/2026/0002', 'nomor_urut' => 2]);
    }

    public function test_penolakan_pembayaran_tidak_mengubah_status_tagihan(): void
    {
        $bayar = $this->catat(500000);

        $this->actingAs($this->admin)
            ->post(route('keuangan.pembayaran.tolak', $bayar), ['catatan' => 'Bukti tidak jelas'])
            ->assertSessionHas('sukses');

        $this->assertSame('ditolak', $bayar->fresh()->status);
        $this->assertSame('belum_bayar', $this->tagihan->fresh()->status);
        $this->assertSame(0, Kuitansi::count());
    }

    public function test_nominal_melebihi_sisa_ditolak(): void
    {
        $this->actingAs($this->admin)
            ->post(route('keuangan.pembayaran.store', $this->tagihan), [
                'nomor_referensi' => 'TRX-X',
                'metode' => 'tunai',
                'tanggal_bayar' => now()->toDateString(),
                'nominal' => 1500000,
            ])
            ->assertSessionHasErrors('nominal');

        $this->assertSame(0, Pembayaran::count());
    }

    public function test_mahasiswa_tidak_dapat_mengubah_status_pembayaran(): void
    {
        $bayar = $this->catat(400000);
        $akun = $this->akunUntukMahasiswa($this->mahasiswa);

        $this->actingAs($akun)
            ->post(route('keuangan.pembayaran.verifikasi', $bayar))
            ->assertForbidden();

        $this->actingAs($akun)
            ->post(route('keuangan.pembayaran.store', $this->tagihan), [
                'nomor_referensi' => 'TRX-HACK',
                'metode' => 'tunai',
                'tanggal_bayar' => now()->toDateString(),
                'nominal' => 1000,
            ])
            ->assertForbidden();

        $this->assertSame('menunggu', $bayar->fresh()->status);
        $this->assertSame(1, Pembayaran::count());
    }

    public function test_operator_hanya_boleh_melihat_pembayaran_prodinyas(): void
    {
        $bayar = $this->catat(400000);
        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $this->prodi->id]);

        $this->actingAs($operator)
            ->get(route('keuangan.pembayaran.index'))
            ->assertOk()
            ->assertSee($this->mahasiswa->nama);

        $this->actingAs($operator)
            ->post(route('keuangan.pembayaran.verifikasi', $bayar))
            ->assertForbidden();

        $prodiLain = $this->buatProdi('SI');
        $operatorLain = $this->pengguna('operator_prodi');
        $operatorLain->update(['prodi_id' => $prodiLain->id]);

        $this->actingAs($operatorLain)
            ->get(route('keuangan.tagihan.show', $this->tagihan))
            ->assertForbidden();

        $kuitansi = Kuitansi::first();
        $this->assertNull($kuitansi);
    }

    public function test_catat_pembayaran_manual_dengan_bukti(): void
    {
        Storage::fake('unggahan');

        $this->actingAs($this->admin)->post(route('keuangan.pembayaran.store', $this->tagihan), [
            'nomor_referensi' => 'TRX-BUKTI',
            'metode' => 'transfer',
            'tanggal_bayar' => now()->toDateString(),
            'nominal' => 400000,
            'bukti' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $bayar = Pembayaran::latest('id')->firstOrFail();
        $this->assertNotNull($bayar->bukti_bayar);
        Storage::disk('unggahan')->assertExists($bayar->bukti_bayar);

        $this->actingAs($this->admin)
            ->get(route('keuangan.pembayaran.bukti', $bayar))
            ->assertOk();
    }

    public function test_mahasiswa_lain_tidak_dapat_membuka_tagihan_dan_kuitansi(): void
    {
        $bayar = $this->catat(1000000);
        $this->actingAs($this->admin)->post(route('keuangan.pembayaran.verifikasi', $bayar));
        $kuitansi = Kuitansi::firstOrFail();

        $pemilik = $this->akunUntukMahasiswa($this->mahasiswa);
        $this->actingAs($pemilik)->get(route('keuangan.tagihan.show', $this->tagihan))->assertOk();
        $this->actingAs($pemilik)->get(route('keuangan.kuitansi.show', $kuitansi))->assertOk();

        $orangLain = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI999']);
        $akunLain = $this->akunUntukMahasiswa($orangLain);

        $this->actingAs($akunLain)->get(route('keuangan.tagihan.show', $this->tagihan))->assertForbidden();
        $this->actingAs($akunLain)->get(route('keuangan.kuitansi.show', $kuitansi))->assertForbidden();
        $this->actingAs($akunLain)->get(route('keuangan.kuitansi.cetak', $kuitansi))->assertForbidden();
    }
}
