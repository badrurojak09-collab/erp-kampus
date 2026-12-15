<?php

namespace Tests\Feature\Sdm;

use App\Models\Cuti;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\PresensiPegawai;
use App\Models\SaldoCuti;
use App\Models\TarifHonor;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederSdmTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_sdm_mengisi_data_contoh(): void
    {
        $this->seed();

        $this->assertSame(9, UnitKerja::count());
        $this->assertSame(5, Jabatan::count());
        $this->assertSame(12, Pegawai::count());
        $this->assertGreaterThan(0, PresensiPegawai::count());
        $this->assertSame(4, Cuti::count());
        $this->assertSame(12, SaldoCuti::count());
        $this->assertSame(1, TarifHonor::where('is_aktif', true)->count());

        $this->assertNotNull(User::where('email', 'sdm@kampus.test')->first());
        $this->assertTrue(User::where('email', 'sdm@kampus.test')->first()->isAdminSdm());

        $this->assertTrue(Cuti::where('status', 'disetujui')->exists());
        $this->assertTrue(Cuti::where('status', 'diajukan')->exists());
        $this->assertTrue(Cuti::where('status', 'ditolak')->exists());
        $this->assertGreaterThan(0, SaldoCuti::where('terpakai', '>', 0)->count());
    }

    public function test_akun_demo_dapat_membuka_halaman_sdm(): void
    {
        $this->seed();

        $sdm = User::where('email', 'sdm@kampus.test')->firstOrFail();

        foreach ([
            'sdm.unit-kerja.index',
            'sdm.jabatan.index',
            'sdm.pegawai.index',
            'sdm.presensi.index',
            'sdm.cuti.index',
            'sdm.saldo-cuti.index',
            'sdm.honor.index',
            'sdm.honor.bulanan',
        ] as $rute) {
            $this->actingAs($sdm)->get(route($rute))->assertOk();
        }

        $dosen = User::where('email', 'dosen@kampus.test')->firstOrFail();
        $this->actingAs($dosen)->get(route('sdm.presensi.index'))->assertOk();
        $this->actingAs($dosen)->get(route('sdm.cuti.index'))->assertOk();
        $this->actingAs($dosen)->get(route('sdm.honor.index'))->assertOk();
        $this->actingAs($dosen)->get(route('sdm.pegawai.index'))->assertForbidden();

        $operator = User::where('email', 'operator.prodi@kampus.test')->firstOrFail();
        $this->actingAs($operator)->get(route('sdm.pegawai.index'))->assertOk();

        $mahasiswa = User::where('email', 'mahasiswa@kampus.test')->firstOrFail();
        $this->actingAs($mahasiswa)->get(route('sdm.presensi.index'))->assertForbidden();
    }

    public function test_halaman_honor_seeder_tidak_kosong(): void
    {
        $this->seed();

        $sdm = User::where('email', 'sdm@kampus.test')->firstOrFail();

        $this->actingAs($sdm)
            ->get(route('sdm.honor.index'))
            ->assertOk()
            ->assertSee('Dr. Budi Santoso')
            ->assertSee('Rp');
    }
}
