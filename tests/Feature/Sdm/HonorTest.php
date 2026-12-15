<?php

namespace Tests\Feature\Sdm;

use App\Models\Dosen;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSdm;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class HonorTest extends TestCase
{
    use MembuatDataSdm;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private TahunAkademik $tahun;

    private User $admin;

    private Dosen $dosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi('TI');
        $this->tahun = $this->buatTahunAkademik();
        $this->admin = $this->pengguna('admin_sdm');

        $data = $this->buatDosenPegawai($this->prodi);
        $this->dosen = $data['dosen'];

        $mk1 = $this->buatMataKuliah($this->prodi, ['sks' => 3]);
        $mk2 = $this->buatMataKuliah($this->prodi, ['sks' => 3]);

        $this->buatKelas($mk1, $this->tahun, $this->dosen, ['kode_kelas' => 'A', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00']);
        $this->buatKelas($mk2, $this->tahun, $this->dosen, ['kode_kelas' => 'B', 'jam_mulai' => '13:00', 'jam_selesai' => '15:00']);
    }

    public function test_honor_per_jam_dihitung_dari_jam_kelas(): void
    {
        $this->buatTarifHonor('per_jam', 100000);

        $this->actingAs($this->admin)
            ->get(route('sdm.honor.index', ['tahun_akademik_id' => $this->tahun->id]))
            ->assertOk()
            ->assertSee($this->dosen->nama)
            ->assertSee('6.400.000')
            ->assertSee('1.066.667');
    }

    public function test_honor_per_sks_dihitung_dari_total_sks(): void
    {
        $this->buatTarifHonor('per_sks', 500000);

        $this->actingAs($this->admin)
            ->get(route('sdm.honor.index', ['tahun_akademik_id' => $this->tahun->id]))
            ->assertOk()
            ->assertSee('3.000.000');
    }

    public function test_admin_dapat_mengubah_tarif_honor(): void
    {
        $this->actingAs($this->admin)
            ->put(route('sdm.honor.tarif.update'), ['dasar' => 'per_sks', 'nominal' => 750000])
            ->assertRedirect(route('sdm.honor.tarif'));

        $this->assertDatabaseHas('tarif_honor', ['dasar' => 'per_sks', 'nominal' => 750000, 'is_aktif' => true]);
    }

    public function test_dosen_hanya_melihat_honor_miliknya(): void
    {
        $this->buatTarifHonor('per_jam', 100000);

        $lain = $this->buatDosenPegawai($this->prodi);
        $mk = $this->buatMataKuliah($this->prodi, ['sks' => 2]);
        $this->buatKelas($mk, $this->tahun, $lain['dosen'], ['kode_kelas' => 'C', 'jam_mulai' => '16:00', 'jam_selesai' => '18:00']);

        $this->actingAs($this->dosen->user)
            ->get(route('sdm.honor.index', ['tahun_akademik_id' => $this->tahun->id]))
            ->assertOk()
            ->assertSee($this->dosen->nama)
            ->assertDontSee($lain['dosen']->nama);
    }

    public function test_operator_hanya_melihat_honor_prodinya(): void
    {
        $this->buatTarifHonor('per_jam', 100000);

        $prodiSi = $this->buatProdi('SI');
        $dosenSi = $this->buatDosenPegawai($prodiSi);
        $mk = $this->buatMataKuliah($prodiSi, ['sks' => 2]);
        $this->buatKelas($mk, $this->tahun, $dosenSi['dosen'], ['kode_kelas' => 'A', 'jam_mulai' => '07:00', 'jam_selesai' => '09:00']);

        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $this->prodi->id]);

        $this->actingAs($operator)
            ->get(route('sdm.honor.index', ['tahun_akademik_id' => $this->tahun->id]))
            ->assertOk()
            ->assertSee($this->dosen->nama)
            ->assertDontSee($dosenSi['dosen']->nama);
    }

    public function test_dosen_tidak_dapat_mengubah_tarif(): void
    {
        $this->actingAs($this->dosen->user)
            ->put(route('sdm.honor.tarif.update'), ['dasar' => 'per_jam', 'nominal' => 1])
            ->assertForbidden();
    }

    public function test_rekap_bulanan_menampilkan_enam_bulan(): void
    {
        $this->buatTarifHonor('per_jam', 100000);

        $this->actingAs($this->admin)
            ->get(route('sdm.honor.bulanan', ['tahun_akademik_id' => $this->tahun->id]))
            ->assertOk()
            ->assertSee('2026-07')
            ->assertSee('2026-12');
    }
}
