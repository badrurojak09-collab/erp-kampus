<?php

namespace Tests\Feature\Sdm;

use App\Models\PresensiPegawai;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSdm;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class PresensiTest extends TestCase
{
    use MembuatDataSdm;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi('TI');
        $this->admin = $this->pengguna('admin_sdm');
    }

    public function test_admin_dapat_menyimpan_presensi_harian(): void
    {
        $pegawai = $this->buatPegawai($this->prodi);

        $this->actingAs($this->admin)
            ->post(route('sdm.presensi.simpan-harian'), [
                'tanggal' => now()->toDateString(),
                'presensi' => [
                    ['pegawai_id' => $pegawai->id, 'status' => 'telat', 'jam_masuk' => '08:25', 'jam_pulang' => '16:00'],
                ],
            ])
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('presensi_pegawai', [
            'pegawai_id' => $pegawai->id,
            'status' => 'telat',
        ]);
    }

    public function test_rekap_bulanan_menghitung_telat_dan_alfa(): void
    {
        $pegawai = $this->buatPegawai($this->prodi);
        $tanggal = now()->startOfMonth();

        PresensiPegawai::create(['pegawai_id' => $pegawai->id, 'tanggal' => $tanggal->toDateString(), 'status' => 'hadir']);
        PresensiPegawai::create(['pegawai_id' => $pegawai->id, 'tanggal' => $tanggal->copy()->addDay()->toDateString(), 'status' => 'telat']);
        PresensiPegawai::create(['pegawai_id' => $pegawai->id, 'tanggal' => $tanggal->copy()->addDays(2)->toDateString(), 'status' => 'telat']);
        PresensiPegawai::create(['pegawai_id' => $pegawai->id, 'tanggal' => $tanggal->copy()->addDays(3)->toDateString(), 'status' => 'alfa']);

        $this->actingAs($this->admin)
            ->get(route('sdm.presensi.index', ['bulan' => now()->format('Y-m')]))
            ->assertOk()
            ->assertSee($pegawai->nama)
            ->assertSee('Telat')
            ->assertSee('Alfa');
    }

    public function test_dosen_hanya_melihat_presensi_miliknya(): void
    {
        $dosen = $this->buatDosenPegawai($this->prodi);
        $lain = $this->buatPegawai($this->prodi, ['nama' => 'Pegawai Lain']);

        PresensiPegawai::create(['pegawai_id' => $dosen['pegawai']->id, 'tanggal' => now()->toDateString(), 'status' => 'hadir']);
        PresensiPegawai::create(['pegawai_id' => $lain->id, 'tanggal' => now()->toDateString(), 'status' => 'alfa']);

        $this->actingAs($dosen['user'])
            ->get(route('sdm.presensi.index'))
            ->assertOk()
            ->assertSee($dosen['pegawai']->nama)
            ->assertDontSee('Pegawai Lain');
    }

    public function test_operator_hanya_melihat_presensi_prodinya_dan_tidak_dapat_mengisi(): void
    {
        $pegawaiTi = $this->buatPegawai($this->prodi, ['nama' => 'Pegawai TI']);
        $prodiSi = $this->buatProdi('SI');
        $pegawaiSi = $this->buatPegawai($prodiSi, ['nama' => 'Pegawai SI']);

        PresensiPegawai::create(['pegawai_id' => $pegawaiTi->id, 'tanggal' => now()->toDateString(), 'status' => 'hadir']);
        PresensiPegawai::create(['pegawai_id' => $pegawaiSi->id, 'tanggal' => now()->toDateString(), 'status' => 'hadir']);

        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $this->prodi->id]);

        $this->actingAs($operator)
            ->get(route('sdm.presensi.index'))
            ->assertOk()
            ->assertSee('Pegawai TI')
            ->assertDontSee('Pegawai SI');

        $this->actingAs($operator)
            ->get(route('sdm.presensi.harian'))
            ->assertForbidden();
    }

    public function test_mahasiswa_tidak_dapat_membuka_presensi(): void
    {
        $mahasiswa = $this->akunUntukMahasiswa($this->buatMahasiswa($this->prodi));

        $this->actingAs($mahasiswa)->get(route('sdm.presensi.index'))->assertForbidden();
    }
}
