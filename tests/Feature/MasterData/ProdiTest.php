<?php

namespace Tests\Feature\MasterData;

use App\Models\Fakultas;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProdiTest extends TestCase
{
    use RefreshDatabase;

    private Fakultas $fakultas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fakultas = Fakultas::create(['kode' => 'FT', 'nama' => 'Fakultas Teknik']);
    }

    public function test_admin_dapat_menambah_prodi(): void
    {
        $this->actingAs($this->pengguna())
            ->post(route('prodi.store'), [
                'fakultas_id' => $this->fakultas->id,
                'kode_prodi' => 'TI',
                'nama' => 'Teknik Informatika',
                'jenjang' => 'S1',
            ])
            ->assertRedirect(route('prodi.index'));

        $this->assertDatabaseHas('prodi', [
            'kode_prodi' => 'TI',
            'fakultas_id' => $this->fakultas->id,
            'jenjang' => 'S1',
        ]);
    }

    public function test_kode_prodi_harus_unik(): void
    {
        Prodi::create([
            'fakultas_id' => $this->fakultas->id,
            'kode_prodi' => 'TI',
            'nama' => 'Teknik Informatika',
            'jenjang' => 'S1',
        ]);

        $this->actingAs($this->pengguna())
            ->post(route('prodi.store'), [
                'fakultas_id' => $this->fakultas->id,
                'kode_prodi' => 'TI',
                'nama' => 'Teknik Informatika Baru',
                'jenjang' => 'S1',
            ])
            ->assertSessionHasErrors('kode_prodi');
    }

    public function test_jenjang_harus_salah_satu_nilai_yang_diizinkan(): void
    {
        $this->actingAs($this->pengguna())
            ->post(route('prodi.store'), [
                'fakultas_id' => $this->fakultas->id,
                'kode_prodi' => 'TI',
                'nama' => 'Teknik Informatika',
                'jenjang' => 'S4',
            ])
            ->assertSessionHasErrors('jenjang');
    }

    public function test_admin_dapat_mengubah_prodi(): void
    {
        $prodi = Prodi::create([
            'fakultas_id' => $this->fakultas->id,
            'kode_prodi' => 'TI',
            'nama' => 'Teknik Informatika',
            'jenjang' => 'S1',
        ]);

        $this->actingAs($this->pengguna())
            ->put(route('prodi.update', $prodi), [
                'fakultas_id' => $this->fakultas->id,
                'kode_prodi' => 'TI',
                'nama' => 'Informatika',
                'jenjang' => 'S2',
            ])
            ->assertRedirect(route('prodi.index'));

        $this->assertDatabaseHas('prodi', ['id' => $prodi->id, 'nama' => 'Informatika', 'jenjang' => 'S2']);
    }

    public function test_prodi_yang_dipakai_mahasiswa_tidak_dapat_dihapus(): void
    {
        $prodi = Prodi::create([
            'fakultas_id' => $this->fakultas->id,
            'kode_prodi' => 'TI',
            'nama' => 'Teknik Informatika',
            'jenjang' => 'S1',
        ]);

        Mahasiswa::create([
            'nim' => '2023TI001',
            'nama' => 'Andi Saputra',
            'prodi_id' => $prodi->id,
            'angkatan' => 2023,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2005-03-14',
            'status' => 'aktif',
        ]);

        $this->actingAs($this->pengguna())
            ->delete(route('prodi.destroy', $prodi))
            ->assertSessionHas('gagal');

        $this->assertNotSoftDeleted('prodi', ['id' => $prodi->id]);
    }
}
