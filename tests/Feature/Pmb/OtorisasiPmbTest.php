<?php

namespace Tests\Feature\Pmb;

use App\Models\AkreditasiInstitusi;
use App\Models\GelombangPmb;
use App\Models\JalurPmb;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataPmb;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class OtorisasiPmbTest extends TestCase
{
    use MembuatDataPmb;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodiTi;

    private GelombangPmb $gelombang;

    private JalurPmb $jalur;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodiTi = $this->buatProdi('TI');
        $this->aturPengaturanPmb();
        $this->gelombang = $this->buatGelombang();
        $this->jalur = $this->buatJalur();
        $this->buatAkreditasiProdi($this->prodiTi, ['peringkat' => 'Unggul', 'lembaga' => 'BAN-PT']);
        AkreditasiInstitusi::aktif()->update([
            'peringkat' => 'Baik Sekali',
            'lembaga' => 'BAN-PT',
            'nomor_sk' => '001/SK/INST/2026',
            'tanggal_sk' => today()->subYear()->toDateString(),
            'masa_berlaku_akhir' => today()->addYears(2)->toDateString(),
        ]);
    }

    public function test_tamu_diarahkan_ke_login_untuk_halaman_pmb_dan_akreditasi(): void
    {
        $this->get(route('pmb.gelombang.index'))->assertRedirect(route('login'));
        $this->get(route('pmb.pendaftaran.index'))->assertRedirect(route('login'));
        $this->get(route('pmb.laporan.index'))->assertRedirect(route('login'));
        $this->get(route('akreditasi.index'))->assertRedirect(route('login'));
    }

    public function test_admin_pmb_dan_super_admin_bisa_mengakses_semua_halaman_pmb_dan_akreditasi(): void
    {
        $pendaftaran = $this->buatPendaftaran($this->gelombang, $this->jalur, $this->prodiTi);
        $akreditasi = $this->prodiTi->akreditasiProdi;

        foreach (['admin_pmb', 'super_admin'] as $peran) {
            $pengguna = $this->pengguna($peran);

            $this->actingAs($pengguna);

            $this->get(route('pmb.gelombang.index'))->assertOk();
            $this->get(route('pmb.gelombang.create'))->assertOk();
            $this->get(route('pmb.gelombang.edit', $this->gelombang))->assertOk();
            $this->get(route('pmb.jalur.index'))->assertOk();
            $this->get(route('pmb.jalur.create'))->assertOk();
            $this->get(route('pmb.jalur.edit', $this->jalur))->assertOk();
            $this->get(route('pmb.pendaftaran.index'))->assertOk();
            $this->get(route('pmb.pendaftaran.show', $pendaftaran))->assertOk();
            $this->get(route('pmb.seleksi.index'))->assertOk();
            $this->get(route('pmb.pengaturan.edit'))->assertOk();
            $this->get(route('pmb.laporan.index'))->assertOk();
            $this->get(route('pmb.laporan.mahasiswa-csv'))->assertOk();
            $this->get(route('pmb.laporan.dosen-csv'))->assertOk();
            $this->get(route('pmb.laporan.prodi-csv'))->assertOk();
            $this->get(route('akreditasi.index'))->assertOk();
            $this->get(route('akreditasi.prodi.create'))->assertOk();
            $this->get(route('akreditasi.prodi.edit', $akreditasi))->assertOk();
            $this->get(route('akreditasi.institusi.edit'))->assertOk();
        }
    }

    public function test_super_admin_dan_admin_pmb_bisa_menyimpan_data(): void
    {
        $this->actingAs($this->pengguna('super_admin'))
            ->post(route('pmb.gelombang.store'), [
                'nama' => 'Gelombang Super Admin',
                'tahun' => 2026,
                'tanggal_buka' => today()->toDateString(),
                'tanggal_tutup' => today()->addDays(5)->toDateString(),
                'kuota' => 10,
                'daya_tampung' => 5,
                'is_aktif' => 1,
            ])->assertRedirect(route('pmb.gelombang.index'));

        $this->assertDatabaseHas('gelombang_pmb', ['nama' => 'Gelombang Super Admin']);

        $this->actingAs($this->pengguna('admin_pmb'))
            ->post(route('pmb.jalur.store'), [
                'kode' => 'KHUSUS',
                'nama' => 'Jalur Khusus',
                'biaya_pendaftaran' => 100000,
                'is_aktif' => 1,
            ])->assertRedirect(route('pmb.jalur.index'));

        $this->assertDatabaseHas('jalur_pmb', ['kode' => 'KHUSUS']);
    }

    public function test_role_lain_hanya_bisa_melihat_akreditasi_tanpa_bisa_mengubah(): void
    {
        $peranLain = ['admin_akademik', 'admin_keuangan', 'admin_sdm', 'pustakawan', 'admin_umum', 'operator_prodi', 'dosen', 'mahasiswa'];

        $akreditasi = $this->prodiTi->akreditasiProdi;

        foreach ($peranLain as $peran) {
            $pengguna = $this->pengguna($peran);

            $this->actingAs($pengguna);

            // Boleh melihat akreditasi.
            $this->get(route('akreditasi.index'))
                ->assertOk()
                ->assertSee($this->prodiTi->nama)
                ->assertSee('Unggul');

            // Tidak boleh mengubah akreditasi.
            $this->get(route('akreditasi.prodi.create'))->assertForbidden();
            $this->post(route('akreditasi.prodi.store'), [
                'prodi_id' => $this->prodiTi->id,
                'peringkat' => 'Baik',
                'lembaga' => 'BAN-PT',
                'nomor_sk' => '999/SK',
                'tanggal_sk' => today()->toDateString(),
                'masa_berlaku_akhir' => today()->addYear()->toDateString(),
            ])->assertForbidden();
            $this->get(route('akreditasi.prodi.edit', $akreditasi))->assertForbidden();
            $this->put(route('akreditasi.prodi.update', $akreditasi), [
                'prodi_id' => $this->prodiTi->id,
                'peringkat' => 'Baik',
                'lembaga' => 'BAN-PT',
                'nomor_sk' => '999/SK',
                'tanggal_sk' => today()->toDateString(),
                'masa_berlaku_akhir' => today()->addYear()->toDateString(),
            ])->assertForbidden();
            $this->delete(route('akreditasi.prodi.destroy', $akreditasi))->assertForbidden();
            $this->get(route('akreditasi.institusi.edit'))->assertForbidden();
            $this->put(route('akreditasi.institusi.update'), [
                'peringkat' => 'Baik',
                'lembaga' => 'BAN-PT',
                'nomor_sk' => '999/SK',
                'tanggal_sk' => today()->toDateString(),
                'masa_berlaku_akhir' => today()->addYear()->toDateString(),
            ])->assertForbidden();

            // Tidak boleh mengakses pengelolaan PMB dan laporan PDDikti.
            $this->get(route('pmb.gelombang.index'))->assertForbidden();
            $this->get(route('pmb.jalur.index'))->assertForbidden();
            $this->get(route('pmb.pendaftaran.index'))->assertForbidden();
            $this->get(route('pmb.seleksi.index'))->assertForbidden();
            $this->get(route('pmb.pengaturan.edit'))->assertForbidden();
            $this->get(route('pmb.laporan.index'))->assertForbidden();
            $this->get(route('pmb.laporan.mahasiswa-csv'))->assertForbidden();
            $this->get(route('pmb.laporan.dosen-csv'))->assertForbidden();
            $this->get(route('pmb.laporan.prodi-csv'))->assertForbidden();
            $this->post(route('pmb.gelombang.store'), [
                'nama' => 'Tidak Boleh',
                'tahun' => 2026,
                'tanggal_buka' => today()->toDateString(),
                'tanggal_tutup' => today()->addDays(5)->toDateString(),
                'kuota' => 10,
                'daya_tampung' => 5,
            ])->assertForbidden();
        }

        $this->assertSame('Unggul', $akreditasi->fresh()->peringkat);
    }

    public function test_sidebar_menampilkan_menu_sesuai_peran(): void
    {
        $this->actingAs($this->pengguna('admin_pmb'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Gelombang PMB')
            ->assertSee('Laporan PDDikti')
            ->assertSee('Akreditasi');

        $this->actingAs($this->pengguna('dosen'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Informasi Mutu')
            ->assertDontSee('Standar Mutu')
            ->assertDontSee('Gelombang PMB')
            ->assertDontSee('Data Pendaftar');
    }
}
