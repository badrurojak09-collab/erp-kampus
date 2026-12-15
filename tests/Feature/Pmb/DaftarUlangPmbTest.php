<?php

namespace Tests\Feature\Pmb;

use App\Models\GelombangPmb;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\MembuatDataPmb;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class DaftarUlangPmbTest extends TestCase
{
    use MembuatDataPmb;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private User $admin;

    private Prodi $prodiTi;

    private GelombangPmb $gelombang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->pengguna('admin_pmb');
        $this->prodiTi = $this->buatProdi('TI');
        $this->aturPengaturanPmb();
        $this->gelombang = $this->buatGelombang(['tahun' => 2026, 'kuota' => 50, 'daya_tampung' => 5]);
    }

    public function test_konfirmasi_daftar_ulang_lalu_admin_memverifikasi_membuat_nim_akun_dan_mahasiswa(): void
    {
        $jalur = $this->buatJalur();
        $pendaftaran = $this->buatPendaftaranLulus($this->gelombang, $jalur, $this->prodiTi, 80, 90, [
            'nama' => 'Siti Aminah',
            'email' => 'siti.aminah@uji.test',
            'tanggal_lahir' => '2008-05-15',
            'jenis_kelamin' => 'P',
            'telepon' => '081298765432',
        ]);

        // Calon konfirmasi tanpa login.
        $this->post(route('pmb.publik.daftar-ulang'), [
            'nomor_pendaftaran' => $pendaftaran->nomor_pendaftaran,
            'tanggal_lahir' => '2008-05-15',
        ])->assertSessionHasNoErrors();

        $pendaftaran->refresh();
        $this->assertSame('lulus', $pendaftaran->status);
        $this->assertSame(today()->toDateString(), $pendaftaran->tanggal_daftar_ulang->toDateString());
        $this->assertSame('belum', $pendaftaran->status_pembayaran);

        // Halaman cek status menampilkan status menunggu verifikasi.
        $this->get(route('pmb.publik.status', [
            'nomor_pendaftaran' => $pendaftaran->nomor_pendaftaran,
            'tanggal_lahir' => '2008-05-15',
        ]))->assertOk()->assertSee('Harap tunggu verifikasi admin PMB');

        // Admin PMB verifikasi pembayaran dan proses daftar ulang.
        $this->actingAs($this->admin)
            ->post(route('pmb.pendaftaran.daftar-ulang', $pendaftaran))
            ->assertRedirect(route('pmb.pendaftaran.show', $pendaftaran))
            ->assertSessionHasNoErrors();

        $pendaftaran->refresh();
        $this->assertSame('daftar_ulang', $pendaftaran->status);
        $this->assertSame('lunas', $pendaftaran->status_pembayaran);
        $this->assertSame('2026TI001', $pendaftaran->nim);
        $this->assertSame($this->admin->id, $pendaftaran->diverifikasi_oleh_id);
        $this->assertNotNull($pendaftaran->mahasiswa_id);
        $this->assertEquals(500000, (float) $pendaftaran->biaya_daftar_ulang);

        $mahasiswa = Mahasiswa::findOrFail($pendaftaran->mahasiswa_id);
        $this->assertSame('2026TI001', $mahasiswa->nim);
        $this->assertSame('Siti Aminah', $mahasiswa->nama);
        $this->assertSame($this->prodiTi->id, $mahasiswa->prodi_id);
        $this->assertSame(2026, $mahasiswa->angkatan);
        $this->assertSame('aktif', $mahasiswa->status);
        $this->assertSame('P', $mahasiswa->jenis_kelamin);
        $this->assertSame(today()->toDateString(), $mahasiswa->tanggal_masuk->toDateString());

        $akun = User::where('email', 'siti.aminah@uji.test')->firstOrFail();
        $this->assertTrue($akun->hasRole('mahasiswa'));
        $this->assertSame($akun->id, $mahasiswa->user_id);
        $this->assertTrue(Hash::check('15052008', $akun->password));
        $this->assertTrue(auth()->attempt(['email' => 'siti.aminah@uji.test', 'password' => '15052008']));
    }

    public function test_daftar_ulang_berurutan_mendapat_nim_berikutnya(): void
    {
        $jalur = $this->buatJalur();
        $pertama = $this->buatPendaftaranLulus($this->gelombang, $jalur, $this->prodiTi, 90, 90, ['nama' => 'Calon Satu']);
        $kedua = $this->buatPendaftaranLulus($this->gelombang, $jalur, $this->prodiTi, 80, 80, ['nama' => 'Calon Dua']);

        $this->actingAs($this->admin)->post(route('pmb.pendaftaran.daftar-ulang', $pertama))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('pmb.pendaftaran.daftar-ulang', $kedua))->assertSessionHasNoErrors();

        $this->assertSame('2026TI001', $pertama->fresh()->nim);
        $this->assertSame('2026TI002', $kedua->fresh()->nim);
        $this->assertSame(2, Mahasiswa::count());
    }

    public function test_admin_dapat_memproses_daftar_ulang_langsung_tanpa_konfirmasi_calon(): void
    {
        $jalur = $this->buatJalur();
        $pendaftaran = $this->buatPendaftaranLulus($this->gelombang, $jalur, $this->prodiTi);

        $this->assertNull($pendaftaran->tanggal_daftar_ulang);

        $this->actingAs($this->admin)
            ->post(route('pmb.pendaftaran.daftar-ulang', $pendaftaran))
            ->assertSessionHasNoErrors();

        $pendaftaran->refresh();
        $this->assertSame('daftar_ulang', $pendaftaran->status);
        $this->assertSame(today()->toDateString(), $pendaftaran->tanggal_daftar_ulang->toDateString());
        $this->assertNotNull($pendaftaran->mahasiswa_id);
    }

    public function test_daftar_ulang_ditolak_di_luar_periode(): void
    {
        $jalur = $this->buatJalur();
        $pendaftaran = $this->buatPendaftaranLulus($this->gelombang, $jalur, $this->prodiTi);

        $this->aturPengaturanPmb([
            'daftar_ulang_mulai' => today()->subDays(10)->toDateString(),
            'daftar_ulang_selesai' => today()->subDay()->toDateString(),
        ]);

        $this->post(route('pmb.publik.daftar-ulang'), [
            'nomor_pendaftaran' => $pendaftaran->nomor_pendaftaran,
            'tanggal_lahir' => '2008-05-15',
        ])->assertSessionHasErrors('daftar_ulang');

        $this->actingAs($this->admin)
            ->post(route('pmb.pendaftaran.daftar-ulang', $pendaftaran))
            ->assertSessionHasErrors('daftar_ulang');

        $this->assertSame('lulus', $pendaftaran->fresh()->status);
        $this->assertSame(0, Mahasiswa::count());
    }

    public function test_daftar_ulang_ditolak_untuk_calon_yang_tidak_lulus(): void
    {
        $jalur = $this->buatJalur();
        $pendaftaran = $this->buatPendaftaran($this->gelombang, $jalur, $this->prodiTi);

        $this->post(route('pmb.publik.daftar-ulang'), [
            'nomor_pendaftaran' => $pendaftaran->nomor_pendaftaran,
            'tanggal_lahir' => '2008-05-15',
        ])->assertSessionHasErrors('daftar_ulang');

        $this->actingAs($this->admin)
            ->post(route('pmb.pendaftaran.daftar-ulang', $pendaftaran))
            ->assertSessionHasErrors('daftar_ulang');

        $this->assertSame('baru', $pendaftaran->fresh()->status);
        $this->assertSame(0, Mahasiswa::count());
    }

    public function test_daftar_ulang_tidak_bisa_diproses_dua_kali(): void
    {
        $jalur = $this->buatJalur();
        $pendaftaran = $this->buatPendaftaranLulus($this->gelombang, $jalur, $this->prodiTi);

        $this->actingAs($this->admin)->post(route('pmb.pendaftaran.daftar-ulang', $pendaftaran))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('pmb.pendaftaran.daftar-ulang', $pendaftaran))->assertSessionHasErrors('daftar_ulang');

        $this->assertSame(1, Mahasiswa::count());
    }

    public function test_calon_lulus_yang_tidak_daftar_ulang_sampai_batas_tanggal_ditandai_gugur(): void
    {
        $jalur = $this->buatJalur();
        $tidakDaftar = $this->buatPendaftaranLulus($this->gelombang, $jalur, $this->prodiTi, 90, 90, ['nama' => 'Calon Gugur']);
        $sudahKonfirmasi = $this->buatPendaftaranLulus($this->gelombang, $jalur, $this->prodiTi, 80, 80, ['nama' => 'Calon Konfirmasi']);

        $this->post(route('pmb.publik.daftar-ulang'), [
            'nomor_pendaftaran' => $sudahKonfirmasi->nomor_pendaftaran,
            'tanggal_lahir' => '2008-05-15',
        ])->assertSessionHasNoErrors();

        $this->aturPengaturanPmb([
            'daftar_ulang_mulai' => today()->subDays(10)->toDateString(),
            'daftar_ulang_selesai' => today()->subDay()->toDateString(),
        ]);

        // Akses halaman admin memicu penandaan gugur.
        $this->actingAs($this->admin)->get(route('pmb.pendaftaran.index'))->assertOk();

        $this->assertSame('gugur', $tidakDaftar->fresh()->status);
        $this->assertSame('lulus', $sudahKonfirmasi->fresh()->status);

        // Halaman cek status publik menampilkan status gugur.
        $this->get(route('pmb.publik.status', [
            'nomor_pendaftaran' => $tidakDaftar->nomor_pendaftaran,
            'tanggal_lahir' => '2008-05-15',
        ]))->assertOk()->assertSee('Gugur')->assertSee('tidak melakukan daftar ulang', false);
    }

    public function test_pengaturan_daftar_ulang_yang_belum_diatur_menolak_daftar_ulang(): void
    {
        $jalur = $this->buatJalur();
        $pendaftaran = $this->buatPendaftaranLulus($this->gelombang, $jalur, $this->prodiTi);

        $this->aturPengaturanPmb([
            'daftar_ulang_mulai' => null,
            'daftar_ulang_selesai' => null,
        ]);

        $this->actingAs($this->admin)
            ->post(route('pmb.pendaftaran.daftar-ulang', $pendaftaran))
            ->assertSessionHasErrors('daftar_ulang');

        $this->assertSame('lulus', $pendaftaran->fresh()->status);
    }
}
