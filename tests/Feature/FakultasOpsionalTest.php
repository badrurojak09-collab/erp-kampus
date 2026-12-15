<?php

namespace Tests\Feature;

use App\Models\Fakultas;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class FakultasOpsionalTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_mode_tanpa_fakultas_menyembunyikan_menu_dan_istilah_fakultas(): void
    {
        $this->assertSame(0, Fakultas::count());

        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('fakultas.index'));

        $this->actingAs($superAdmin)
            ->get(route('prodi.index'))
            ->assertOk()
            ->assertSee('Program Studi')
            ->assertDontSee('Fakultas');

        $this->actingAs($superAdmin)
            ->get(route('prodi.create'))
            ->assertOk()
            ->assertDontSee('fakultas_id');

        $adminSdm = $this->pengguna('admin_sdm');

        $this->actingAs($adminSdm)
            ->get(route('sdm.unit-kerja.create'))
            ->assertOk()
            ->assertDontSee('fakultas_id');
    }

    public function test_prodi_dapat_dibuat_tanpa_fakultas(): void
    {
        $this->actingAs($this->pengguna('super_admin'))
            ->post(route('prodi.store'), [
                'fakultas_id' => '',
                'kode_prodi' => 'MI',
                'nama' => 'Manajemen Informatika',
                'jenjang' => 'D3',
            ])
            ->assertRedirect(route('prodi.index'));

        $this->assertDatabaseHas('prodi', [
            'kode_prodi' => 'MI',
            'nama' => 'Manajemen Informatika',
            'fakultas_id' => null,
        ]);
    }

    public function test_prodi_tanpa_fakultas_tetap_bisa_saat_fakultas_sudah_ada(): void
    {
        $fakultas = $this->buatFakultas();

        $this->actingAs($this->pengguna('super_admin'))
            ->post(route('prodi.store'), [
                'fakultas_id' => '',
                'kode_prodi' => 'MI',
                'nama' => 'Manajemen Informatika',
                'jenjang' => 'D3',
            ])
            ->assertRedirect(route('prodi.index'));

        $prodi = Prodi::where('kode_prodi', 'MI')->firstOrFail();
        $this->assertNull($prodi->fakultas_id);

        $this->actingAs($this->pengguna('super_admin'))
            ->post(route('prodi.store'), [
                'fakultas_id' => $fakultas->id,
                'kode_prodi' => 'TI',
                'nama' => 'Teknik Informatika',
                'jenjang' => 'S1',
            ])
            ->assertRedirect(route('prodi.index'));

        $this->assertDatabaseHas('prodi', ['kode_prodi' => 'TI', 'fakultas_id' => $fakultas->id]);
    }

    public function test_mode_dengan_fakultas_menampilkan_menu_dan_pilihan_fakultas(): void
    {
        $fakultas = $this->buatFakultas();

        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('fakultas.index'));

        $this->actingAs($superAdmin)
            ->get(route('prodi.index'))
            ->assertOk()
            ->assertSee('Fakultas');

        $this->actingAs($superAdmin)
            ->get(route('prodi.create'))
            ->assertOk()
            ->assertSee('Tanpa fakultas');
    }
}
