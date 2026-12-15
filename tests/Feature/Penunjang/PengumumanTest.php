<?php

namespace Tests\Feature\Penunjang;

use App\Models\Pengumuman;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataPenunjang;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class PengumumanTest extends TestCase
{
    use MembuatDataPenunjang;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodiTi;

    private Prodi $prodiSi;

    private User $adminUmum;

    private User $akunMahasiswaTi;

    private User $akunMahasiswaSi;

    private User $akunDosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodiTi = $this->buatProdi('TI');
        $this->prodiSi = $this->buatProdi('SI');
        $this->adminUmum = $this->pengguna('admin_umum');

        $mahasiswaTi = $this->buatMahasiswa($this->prodiTi);
        $this->akunMahasiswaTi = $this->akunUntukMahasiswa($mahasiswaTi);

        $mahasiswaSi = $this->buatMahasiswa($this->prodiSi);
        $this->akunMahasiswaSi = $this->akunUntukMahasiswa($mahasiswaSi);

        $dosen = $this->buatDosen($this->prodiTi);
        $this->akunDosen = $this->akunUntukDosen($dosen);
    }

    public function test_pengumuman_target_semua_tampil_untuk_semua_pengguna(): void
    {
        $this->buatPengumuman(['judul' => 'Pengumuman Untuk Semua', 'target' => 'semua']);

        foreach ([$this->akunMahasiswaTi, $this->akunDosen, $this->pengguna('pustakawan')] as $akun) {
            $this->actingAs($akun)
                ->get(route('pengumuman.index'))
                ->assertOk()
                ->assertSee('Pengumuman Untuk Semua');
        }

        $this->actingAs($this->akunMahasiswaTi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pengumuman Untuk Semua');
    }

    public function test_pengumuman_target_peran_hanya_tampil_untuk_peran_terkait(): void
    {
        $this->buatPengumuman([
            'judul' => 'Rapat Khusus Dosen',
            'target' => 'peran',
            'target_peran' => 'dosen',
        ]);

        $this->actingAs($this->akunDosen)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertSee('Rapat Khusus Dosen');

        $this->actingAs($this->akunMahasiswaTi)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertDontSee('Rapat Khusus Dosen');

        $this->actingAs($this->akunMahasiswaTi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Rapat Khusus Dosen');

        $this->actingAs($this->akunDosen)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rapat Khusus Dosen');
    }

    public function test_pengumuman_target_prodi_hanya_tampil_untuk_prodi_terkait(): void
    {
        $this->buatPengumuman([
            'judul' => 'Khusus Teknik Informatika',
            'target' => 'prodi',
            'target_prodi_id' => $this->prodiTi->id,
        ]);

        $this->actingAs($this->akunMahasiswaTi)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertSee('Khusus Teknik Informatika');

        $this->actingAs($this->akunMahasiswaSi)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertDontSee('Khusus Teknik Informatika');

        $operatorTi = $this->pengguna('operator_prodi');
        $operatorTi->update(['prodi_id' => $this->prodiTi->id]);
        $this->actingAs($operatorTi)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertSee('Khusus Teknik Informatika');

        $operatorSi = $this->pengguna('operator_prodi');
        $operatorSi->update(['prodi_id' => $this->prodiSi->id]);
        $this->actingAs($operatorSi)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertDontSee('Khusus Teknik Informatika');
    }

    public function test_draf_expired_dan_belum_mulai_tidak_tampil(): void
    {
        $this->buatPengumuman(['judul' => 'Masih Draf', 'status' => 'draf']);
        $this->buatPengumuman([
            'judul' => 'Sudah Berakhir',
            'tanggal_mulai' => now()->subDays(10)->toDateString(),
            'tanggal_berakhir' => now()->subDay()->toDateString(),
        ]);
        $this->buatPengumuman([
            'judul' => 'Belum Dimulai',
            'tanggal_mulai' => now()->addDays(2)->toDateString(),
            'tanggal_berakhir' => now()->addDays(10)->toDateString(),
        ]);
        $this->buatPengumuman(['judul' => 'Sedang Aktif']);

        $this->actingAs($this->akunMahasiswaTi)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertSee('Sedang Aktif')
            ->assertDontSee('Masih Draf')
            ->assertDontSee('Sudah Berakhir')
            ->assertDontSee('Belum Dimulai');
    }

    public function test_admin_umum_dapat_mengelola_pengumuman_dan_peran_lain_tidak(): void
    {
        $this->actingAs($this->adminUmum)
            ->post(route('pengumuman.kelola.store'), [
                'judul' => 'Pengumuman Baru',
                'isi' => 'Isi pengumuman baru yang cukup panjang.',
                'target' => 'peran',
                'target_peran' => 'mahasiswa',
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_berakhir' => now()->addWeek()->toDateString(),
                'status' => 'terbit',
            ])
            ->assertRedirect(route('pengumuman.kelola.index'));

        $pengumuman = Pengumuman::firstOrFail();
        $this->assertSame('mahasiswa', $pengumuman->target_peran);
        $this->assertSame('terbit', $pengumuman->status);

        $this->actingAs($this->adminUmum)
            ->put(route('pengumuman.kelola.update', $pengumuman), [
                'judul' => 'Pengumuman Diubah',
                'isi' => 'Isi pengumuman yang sudah diubah.',
                'target' => 'semua',
                'target_peran' => 'dosen',
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_berakhir' => now()->addWeek()->toDateString(),
                'status' => 'draf',
            ])
            ->assertRedirect(route('pengumuman.kelola.index'));

        $pengumuman->refresh();
        $this->assertSame('semua', $pengumuman->target);
        $this->assertNull($pengumuman->target_peran);
        $this->assertSame('draf', $pengumuman->status);

        $this->actingAs($this->akunMahasiswaTi)
            ->get(route('pengumuman.kelola.index'))
            ->assertForbidden();
        $this->actingAs($this->akunDosen)
            ->post(route('pengumuman.kelola.store'), ['judul' => 'Ilegal'])
            ->assertForbidden();
        $this->actingAs($this->pengguna('pustakawan'))
            ->get(route('pengumuman.kelola.index'))
            ->assertForbidden();

        $this->actingAs($this->adminUmum)
            ->delete(route('pengumuman.kelola.destroy', $pengumuman))
            ->assertRedirect(route('pengumuman.kelola.index'));
        $this->assertSoftDeleted('pengumuman', ['id' => $pengumuman->id]);

        $this->actingAs($this->pengguna('super_admin'))
            ->get(route('pengumuman.kelola.index'))
            ->assertOk();
    }

    public function test_pengumuman_draf_tidak_dapat_dilihat_peran_biasa(): void
    {
        $pengumuman = $this->buatPengumuman(['judul' => 'Rahasia Draf', 'status' => 'draf']);

        $this->actingAs($this->akunMahasiswaTi)
            ->get(route('pengumuman.show', $pengumuman))
            ->assertForbidden();
    }
}
