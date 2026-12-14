<?php

namespace Tests\Feature\MasterData;

use App\Models\Fakultas;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FakultasTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_fakultas_dapat_dicari(): void
    {
        Fakultas::create(['kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        Fakultas::create(['kode' => 'FEB', 'nama' => 'Fakultas Ekonomi dan Bisnis']);

        $this->actingAs($this->pengguna())
            ->get(route('fakultas.index', ['q' => 'Teknik']))
            ->assertOk()
            ->assertSee('Fakultas Teknik')
            ->assertDontSee('Fakultas Ekonomi dan Bisnis');
    }

    public function test_admin_dapat_menambah_fakultas(): void
    {
        $this->actingAs($this->pengguna())
            ->post(route('fakultas.store'), [
                'kode' => 'FT',
                'nama' => 'Fakultas Teknik',
                'dekan' => 'Dr. Bambang Wijaya',
            ])
            ->assertRedirect(route('fakultas.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('fakultas', [
            'kode' => 'FT',
            'nama' => 'Fakultas Teknik',
            'dekan' => 'Dr. Bambang Wijaya',
        ]);
    }

    public function test_validasi_kode_dan_nama_fakultas_wajib_diisi(): void
    {
        $this->actingAs($this->pengguna())
            ->post(route('fakultas.store'), ['kode' => '', 'nama' => ''])
            ->assertSessionHasErrors(['kode', 'nama']);
    }

    public function test_kode_fakultas_harus_unik(): void
    {
        Fakultas::create(['kode' => 'FT', 'nama' => 'Fakultas Teknik']);

        $this->actingAs($this->pengguna())
            ->post(route('fakultas.store'), ['kode' => 'FT', 'nama' => 'Fakultas Lain'])
            ->assertSessionHasErrors('kode');
    }

    public function test_admin_dapat_mengubah_fakultas(): void
    {
        $fakultas = Fakultas::create(['kode' => 'FT', 'nama' => 'Fakultas Teknik']);

        $this->actingAs($this->pengguna())
            ->put(route('fakultas.update', $fakultas), [
                'kode' => 'FT',
                'nama' => 'Fakultas Teknik Sipil',
            ])
            ->assertRedirect(route('fakultas.index'));

        $this->assertDatabaseHas('fakultas', ['id' => $fakultas->id, 'nama' => 'Fakultas Teknik Sipil']);
    }

    public function test_admin_dapat_menghapus_fakultas_tanpa_prodi(): void
    {
        $fakultas = Fakultas::create(['kode' => 'FT', 'nama' => 'Fakultas Teknik']);

        $this->actingAs($this->pengguna())
            ->delete(route('fakultas.destroy', $fakultas))
            ->assertRedirect(route('fakultas.index'));

        $this->assertSoftDeleted('fakultas', ['id' => $fakultas->id]);
    }

    public function test_fakultas_dengan_prodi_tidak_dapat_dihapus(): void
    {
        $fakultas = Fakultas::create(['kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        Prodi::create([
            'fakultas_id' => $fakultas->id,
            'kode_prodi' => 'TI',
            'nama' => 'Teknik Informatika',
            'jenjang' => 'S1',
        ]);

        $this->actingAs($this->pengguna())
            ->delete(route('fakultas.destroy', $fakultas))
            ->assertSessionHas('gagal');

        $this->assertNotSoftDeleted('fakultas', ['id' => $fakultas->id]);
    }
}
