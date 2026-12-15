<?php

namespace Tests\Feature\Pmb;

use App\Models\GelombangPmb;
use App\Models\PendaftaranPmb;
use App\Models\Prodi;
use App\Models\User;
use App\Services\PmbService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataPmb;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class SeleksiPmbTest extends TestCase
{
    use MembuatDataPmb;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private User $admin;

    private Prodi $prodiTi;

    private Prodi $prodiSi;

    private GelombangPmb $gelombang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->pengguna('admin_pmb');
        $this->prodiTi = $this->buatProdi('TI');
        $this->prodiSi = $this->buatProdi('SI');
        $this->aturPengaturanPmb();
        $this->gelombang = $this->buatGelombang(['kuota' => 50, 'daya_tampung' => 1]);
    }

    public function test_skor_akhir_memakai_bobot_dan_peringkat_per_prodi_lalu_tetapkan_status(): void
    {
        $jalur = $this->buatJalur();

        $a = $this->buatPendaftaran($this->gelombang, $jalur, $this->prodiTi, null, ['nama' => 'A']);
        $b = $this->buatPendaftaran($this->gelombang, $jalur, $this->prodiTi, null, ['nama' => 'B']);
        $c = $this->buatPendaftaran($this->gelombang, $jalur, $this->prodiTi, null, ['nama' => 'C']);
        $d = $this->buatPendaftaran($this->gelombang, $jalur, $this->prodiSi, null, ['nama' => 'D']);
        $e = $this->buatPendaftaran($this->gelombang, $jalur, $this->prodiSi, null, ['nama' => 'E']);

        $this->actingAs($this->admin);

        // A: 80*40% + 90*60% = 32 + 54 = 86
        $this->post(route('pmb.pendaftaran.skor', $a), ['skor_rapor' => 80, 'skor_tes' => 90])->assertSessionHasNoErrors();
        $this->post(route('pmb.pendaftaran.skor', $b), ['skor_rapor' => 90, 'skor_tes' => 80])->assertSessionHasNoErrors(); // 84
        $this->post(route('pmb.pendaftaran.skor', $c), ['skor_rapor' => 70, 'skor_tes' => 70])->assertSessionHasNoErrors(); // 70
        $this->post(route('pmb.pendaftaran.skor', $d), ['skor_rapor' => 60, 'skor_tes' => 70])->assertSessionHasNoErrors(); // 66
        $this->post(route('pmb.pendaftaran.skor', $e), ['skor_rapor' => 70, 'skor_tes' => 60])->assertSessionHasNoErrors(); // 64

        $this->assertEquals(86.0, (float) $a->fresh()->skor_akhir);
        $this->assertEquals(84.0, (float) $b->fresh()->skor_akhir);
        $this->assertEquals(66.0, (float) $d->fresh()->skor_akhir);

        $this->post(route('pmb.seleksi.hitung'), ['gelombang_id' => $this->gelombang->id])
            ->assertRedirect(route('pmb.seleksi.index', ['gelombang_id' => $this->gelombang->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $a->fresh()->peringkat);
        $this->assertSame(2, $b->fresh()->peringkat);
        $this->assertSame(3, $c->fresh()->peringkat);
        // Peringkat dihitung ulang per prodi.
        $this->assertSame(1, $d->fresh()->peringkat);
        $this->assertSame(2, $e->fresh()->peringkat);

        $this->post(route('pmb.seleksi.tetapkan'), ['gelombang_id' => $this->gelombang->id])
            ->assertRedirect(route('pmb.seleksi.index', ['gelombang_id' => $this->gelombang->id]))
            ->assertSessionHasNoErrors();

        // Kuota 1 per prodi, cadangan minimal 1.
        $this->assertSame('lulus', $a->fresh()->status);
        $this->assertSame('cadangan', $b->fresh()->status);
        $this->assertSame('tidak_lulus', $c->fresh()->status);
        $this->assertSame('lulus', $d->fresh()->status);
        $this->assertSame('cadangan', $e->fresh()->status);
    }

    public function test_bobot_dapat_diubah_dan_skor_akhir_menyesuaikan(): void
    {
        $jalur = $this->buatJalur();
        $pendaftaran = $this->buatPendaftaran($this->gelombang, $jalur, $this->prodiTi);

        $this->actingAs($this->admin);

        $this->put(route('pmb.pengaturan.update'), [
            'bobot_rapor' => 30,
            'bobot_tes' => 60,
            'daftar_ulang_mulai' => today()->toDateString(),
            'daftar_ulang_selesai' => today()->addDays(5)->toDateString(),
            'biaya_daftar_ulang' => 500000,
        ])->assertSessionHasErrors('bobot_tes');

        $this->put(route('pmb.pengaturan.update'), [
            'bobot_rapor' => 50,
            'bobot_tes' => 50,
            'daftar_ulang_mulai' => today()->toDateString(),
            'daftar_ulang_selesai' => today()->addDays(5)->toDateString(),
            'biaya_daftar_ulang' => 750000,
        ])->assertSessionHasNoErrors();

        $this->post(route('pmb.pendaftaran.skor', $pendaftaran), ['skor_rapor' => 80, 'skor_tes' => 90])
            ->assertSessionHasNoErrors();

        $this->assertEquals(85.0, (float) $pendaftaran->fresh()->skor_akhir);
    }

    public function test_peringkat_tidak_menghitung_pendaftar_tanpa_skor(): void
    {
        $jalur = $this->buatJalur();
        $berskor = $this->buatPendaftaran($this->gelombang, $jalur, $this->prodiTi);
        $tanpaSkor = $this->buatPendaftaran($this->gelombang, $jalur, $this->prodiTi);

        $service = app(PmbService::class);
        $service->simpanSkor($berskor, 80, 80);
        $jumlah = $service->hitungPeringkat($this->gelombang);

        $this->assertSame(1, $jumlah);
        $this->assertSame(1, $berskor->fresh()->peringkat);
        $this->assertNull($tanpaSkor->fresh()->peringkat);

        $tanpaSkor->update(['status' => 'lulus', 'tanggal_daftar_ulang' => today()->toDateString()]);
        $service->tetapkanStatus($this->gelombang);

        $this->assertSame('lulus', $tanpaSkor->fresh()->status);
        $this->assertSame(0, PendaftaranPmb::where('prodi_pilihan_1_id', $this->prodiTi->id)->where('status', 'tidak_lulus')->count());
    }

    public function test_skor_ditolak_untuk_pendaftar_yang_sudah_lulus(): void
    {
        $jalur = $this->buatJalur();
        $lulus = $this->buatPendaftaranLulus($this->gelombang, $jalur, $this->prodiTi);

        $this->actingAs($this->admin)
            ->post(route('pmb.pendaftaran.skor', $lulus), ['skor_rapor' => 90, 'skor_tes' => 90])
            ->assertSessionHasErrors('skor');

        $this->assertEquals(86.0, (float) $lulus->fresh()->skor_akhir);
    }

    public function test_admin_dapat_mengubah_status_seleksi_secara_manual(): void
    {
        $jalur = $this->buatJalur();
        $pendaftaran = $this->buatPendaftaranLulus($this->gelombang, $jalur, $this->prodiTi);

        $this->actingAs($this->admin)
            ->post(route('pmb.pendaftaran.status', $pendaftaran), [
                'status' => 'cadangan',
                'catatan' => 'Disesuaikan kuota prodi.',
            ])
            ->assertSessionHasNoErrors();

        $pendaftaran->refresh();
        $this->assertSame('cadangan', $pendaftaran->status);
        $this->assertSame('Disesuaikan kuota prodi.', $pendaftaran->catatan);
    }
}
