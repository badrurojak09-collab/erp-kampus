<?php

namespace Tests\Feature;

use App\Models\AkunKeuangan;
use App\Models\Jurnal;
use App\Models\Pembayaran;
use App\Models\PengaturanSistem;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\QrisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch15QrisJurnalTest extends TestCase
{
    use MembuatDataKeuangan;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private function aktifkanQris(array $tambahan = []): void
    {
        $pengaturan = PengaturanSistem::aktif();
        $pengaturan->update(array_merge([
            'qris_aktif' => true,
            'qris_gambar' => 'qris/uji.png',
            'qris_nama_merchant' => 'Kampus Uji',
            'qris_nmid' => 'ID123456',
            'qris_catatan' => 'Cantumkan NIM',
            'qris_batas_jam' => 24,
        ], $tambahan));
    }

    /**
     * Buat akun mahasiswa beserta satu tagihan SPP.
     *
     * @return array{0: User, 1: Tagihan}
     */
    private function siapkanMahasiswa(float $nominal = 1500000): array
    {
        $prodi = $this->buatProdi();
        $tahun = $this->buatTahunAkademik();
        $mahasiswa = $this->buatMahasiswa($prodi);
        $user = $this->akunUntukMahasiswa($mahasiswa);
        $jenis = $this->buatJenisTagihan('SPP');
        $tagihan = $this->buatTagihan($mahasiswa, $tahun, $jenis, $nominal);

        return [$user, $tagihan];
    }

    public function test_mahasiswa_bisa_bayar_qris_dan_unggah_bukti(): void
    {
        Storage::fake('unggahan');
        $this->aktifkanQris();
        [$mahasiswa, $tagihan] = $this->siapkanMahasiswa();

        $respon = $this->actingAs($mahasiswa)->post(route('keuangan.qris.mulai', $tagihan));
        $pembayaran = Pembayaran::where('tagihan_id', $tagihan->id)->where('metode', 'qris')->first();

        $respon->assertSessionHasNoErrors();
        $this->assertNotNull($pembayaran, 'Pembayaran QRIS tidak dibuat. Status: '.$respon->getStatusCode());
        $respon->assertRedirect(route('keuangan.qris.show', $pembayaran));
        $this->assertSame('menunggu', $pembayaran->status);
        $this->assertSame((float) (1500000 + $pembayaran->kode_unik), (float) $pembayaran->nominal);
        $this->assertGreaterThanOrEqual(100, $pembayaran->kode_unik);
        $this->assertLessThanOrEqual(999, $pembayaran->kode_unik);
        $this->assertNotNull($pembayaran->nomor_qris);
        $this->assertNotNull($pembayaran->qris_expired_at);

        $this->actingAs($mahasiswa)->get(route('keuangan.qris.show', $pembayaran))
            ->assertOk()
            ->assertSee('Nominal yang harus dibayar')
            ->assertSee(number_format((float) $pembayaran->nominal, 0, ',', '.'));

        $bukti = UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf');
        $this->actingAs($mahasiswa)->post(route('keuangan.qris.bukti', $pembayaran), ['bukti' => $bukti])
            ->assertRedirect(route('keuangan.qris.show', $pembayaran));

        $pembayaran->refresh();
        $this->assertNotNull($pembayaran->bukti_bayar);
        $this->assertSame('menunggu', $pembayaran->status);
        Storage::disk('unggahan')->assertExists($pembayaran->bukti_bayar);
    }

    public function test_mahasiswa_lain_tidak_bisa_akses_pembayaran_qris(): void
    {
        Storage::fake('unggahan');
        $this->aktifkanQris();
        [$pemilik, $tagihan] = $this->siapkanMahasiswa();
        $lain = $this->pengguna('mahasiswa');

        $this->actingAs($pemilik)->post(route('keuangan.qris.mulai', $tagihan));
        $pembayaran = Pembayaran::where('tagihan_id', $tagihan->id)->firstOrFail();

        $this->actingAs($lain)->get(route('keuangan.qris.show', $pembayaran))->assertForbidden();
        $this->actingAs($lain)->post(route('keuangan.qris.bukti', $pembayaran), [
            'bukti' => UploadedFile::fake()->image('bukti.png'),
        ])->assertForbidden();
        $this->actingAs($lain)->post(route('keuangan.qris.mulai', $tagihan))->assertForbidden();
        $this->assertNull($pembayaran->fresh()->bukti_bayar);
    }

    public function test_mahasiswa_tidak_bisa_mengubah_nominal_qris(): void
    {
        Storage::fake('unggahan');
        $this->aktifkanQris();
        [$mahasiswa, $tagihan] = $this->siapkanMahasiswa();

        $this->actingAs($mahasiswa)->post(route('keuangan.qris.mulai', $tagihan), ['nominal' => 1000]);
        $pembayaran = Pembayaran::where('tagihan_id', $tagihan->id)->firstOrFail();
        $nominalAwal = (float) $pembayaran->nominal;

        $this->actingAs($mahasiswa)->post(route('keuangan.qris.bukti', $pembayaran), [
            'bukti' => UploadedFile::fake()->image('bukti.png'),
            'nominal' => 1000,
            'kode_unik' => 1,
        ]);

        $pembayaran->refresh();
        $this->assertSame($nominalAwal, (float) $pembayaran->nominal);
        $this->assertSame((float) (1500000 + $pembayaran->kode_unik), (float) $pembayaran->nominal);
        $this->assertNotSame(1, $pembayaran->kode_unik);
    }

    public function test_admin_verifikasi_qris_membuat_jurnal_debit_sama_dengan_kredit(): void
    {
        Storage::fake('unggahan');
        $this->aktifkanQris();
        [$mahasiswa, $tagihan] = $this->siapkanMahasiswa();
        $admin = $this->adminKeuangan();

        $this->actingAs($mahasiswa)->post(route('keuangan.qris.mulai', $tagihan));
        $pembayaran = Pembayaran::where('tagihan_id', $tagihan->id)->firstOrFail();

        $this->actingAs($admin)->get(route('keuangan.pembayaran.qris'))
            ->assertOk()
            ->assertSee($mahasiswa->mahasiswa->nim);

        $this->actingAs($admin)->post(route('keuangan.pembayaran.verifikasi', $pembayaran))
            ->assertRedirect();

        $pembayaran->refresh();
        $tagihan->refresh();

        $this->assertSame('terverifikasi', $pembayaran->status);
        $this->assertNotNull($pembayaran->kuitansi);
        $this->assertSame('lunas', $tagihan->status);

        $jurnal = Jurnal::with('detail.akun')->where('referensi_id', $pembayaran->id)->first();
        $this->assertNotNull($jurnal);
        $this->assertSame($jurnal->total_debit, $jurnal->total_kredit);
        $this->assertSame((float) $pembayaran->nominal, $jurnal->total_debit);

        $kas = $jurnal->detail->firstWhere('akun.kode', '1101');
        $this->assertNotNull($kas);
        $this->assertSame((float) $pembayaran->nominal, (float) $kas->debit);

        $spp = $jurnal->detail->firstWhere('akun.kode', '4101');
        $this->assertNotNull($spp);
        $this->assertSame(1500000.0, (float) $spp->kredit);

        $this->actingAs($admin)->get(route('keuangan.jurnal.show', $jurnal))->assertOk()->assertSee($jurnal->nomor);
        $this->actingAs($admin)->get(route('keuangan.neraca.index'))->assertOk();
        $this->actingAs($admin)->get(route('keuangan.rekap.index'))->assertOk();
    }

    public function test_penolakan_tidak_membuat_jurnal_dan_pembatalan_membalik_jurnal(): void
    {
        Storage::fake('unggahan');
        $this->aktifkanQris();
        [$mahasiswa, $tagihan] = $this->siapkanMahasiswa();
        $admin = $this->adminKeuangan();

        $this->actingAs($mahasiswa)->post(route('keuangan.qris.mulai', $tagihan));
        $pembayaran = Pembayaran::where('tagihan_id', $tagihan->id)->firstOrFail();

        $this->actingAs($admin)->post(route('keuangan.pembayaran.tolak', $pembayaran), ['catatan' => 'Bukti tidak jelas'])
            ->assertRedirect();

        $this->assertSame('ditolak', $pembayaran->fresh()->status);
        $this->assertSame(0, Jurnal::where('referensi_id', $pembayaran->id)->count());

        // Ajukan ulang, verifikasi, lalu batalkan.
        $this->actingAs($mahasiswa)->post(route('keuangan.qris.mulai', $tagihan));
        $baru = Pembayaran::where('tagihan_id', $tagihan->id)->where('status', 'menunggu')->firstOrFail();
        $this->actingAs($admin)->post(route('keuangan.pembayaran.verifikasi', $baru))->assertRedirect();

        $asli = Jurnal::where('referensi_id', $baru->id)->where('sumber', '!=', 'pembalikan')->firstOrFail();
        $this->actingAs($admin)->post(route('keuangan.pembayaran.batalkan', $baru), ['catatan' => 'Salah cocok mutasi'])
            ->assertRedirect();

        $this->assertSame('ditolak', $baru->fresh()->status);
        $pembalik = Jurnal::where('dibalik_dari_id', $asli->id)->with('detail')->first();
        $this->assertNotNull($pembalik);
        $this->assertSame($pembalik->total_debit, $pembalik->total_kredit);
        $this->assertSame($asli->total_debit, $pembalik->total_debit);
        $this->assertDatabaseHas('jurnal', ['id' => $asli->id]);
        $this->assertSame(1, Jurnal::where('dibalik_dari_id', $asli->id)->count());
        $this->assertNotSame('lunas', $tagihan->fresh()->status);
    }

    public function test_non_admin_tidak_bisa_ubah_pengaturan_qris(): void
    {
        Storage::fake('unggahan');
        $mahasiswa = $this->pengguna('mahasiswa');
        $dosen = $this->pengguna('dosen');

        $this->actingAs($mahasiswa)->get(route('keuangan.qris.pengaturan'))->assertForbidden();
        $this->actingAs($mahasiswa)->put(route('keuangan.qris.update'), [
            'qris_aktif' => 1,
            'qris_nama_merchant' => 'Curang',
        ])->assertForbidden();
        $this->actingAs($dosen)->put(route('keuangan.qris.update'), [
            'qris_aktif' => 1,
            'qris_nama_merchant' => 'Curang',
        ])->assertForbidden();

        $pengaturan = PengaturanSistem::aktif();
        $this->assertNotSame('Curang', $pengaturan->fresh()->qris_nama_merchant);
    }

    public function test_admin_keuangan_bisa_simpan_pengaturan_qris_dan_akun(): void
    {
        Storage::fake('unggahan');
        $admin = $this->adminKeuangan();

        $this->actingAs($admin)->get(route('keuangan.qris.pengaturan'))->assertOk();

        $this->actingAs($admin)->put(route('keuangan.qris.update'), [
            'qris_aktif' => 1,
            'qris_nama_merchant' => 'Universitas Uji',
            'qris_nmid' => 'NMID999',
            'qris_catatan' => 'Cantumkan NIM',
            'qris_batas_jam' => 12,
            'qris_gambar' => UploadedFile::fake()->image('qris.png', 400, 400),
        ])->assertRedirect(route('keuangan.qris.pengaturan'));

        $pengaturan = PengaturanSistem::aktif()->fresh();
        $this->assertTrue((bool) $pengaturan->qris_aktif);
        $this->assertSame('Universitas Uji', $pengaturan->qris_nama_merchant);
        $this->assertSame(12, $pengaturan->qris_batas_jam);
        $this->assertNotNull($pengaturan->qris_gambar);
        $this->assertStringStartsWith('qris/', $pengaturan->qris_gambar);
        Storage::disk('unggahan')->assertExists($pengaturan->qris_gambar);

        $this->actingAs($admin)->get(route('keuangan.akun.index'))->assertOk();
        $this->actingAs($admin)->post(route('keuangan.akun.store'), [
            'kode' => '5101',
            'nama' => 'Beban Listrik',
            'tipe' => 'beban',
        ])->assertRedirect(route('keuangan.akun.index'));
        $this->assertDatabaseHas('akun_keuangan', ['kode' => '5101', 'nama' => 'Beban Listrik', 'tipe' => 'beban']);

        $this->assertGreaterThanOrEqual(5, AkunKeuangan::count());
        $this->assertSame(12, (int) app(QrisService::class)->pengaturan()['batas_jam']);
    }
}
