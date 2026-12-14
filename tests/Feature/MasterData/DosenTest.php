<?php

namespace Tests\Feature\MasterData;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DosenTest extends TestCase
{
    use RefreshDatabase;

    private Prodi $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        $fakultas = Fakultas::create(['kode' => 'FT', 'nama' => 'Fakultas Teknik']);

        $this->prodi = Prodi::create([
            'fakultas_id' => $fakultas->id,
            'kode_prodi' => 'TI',
            'nama' => 'Teknik Informatika',
            'jenjang' => 'S1',
        ]);
    }

    private function dataDosen(array $ubah = []): array
    {
        return array_merge([
            'nidn' => '0512038501',
            'nama' => 'Dr. Budi Santoso, S.Kom., M.Kom.',
            'prodi_id' => $this->prodi->id,
            'jabatan_akademik' => 'Lektor Kepala',
            'pendidikan_terakhir' => 'S3',
            'status' => 'aktif',
        ], $ubah);
    }

    public function test_admin_dapat_menambah_dosen(): void
    {
        $this->actingAs($this->pengguna())
            ->post(route('dosen.store'), $this->dataDosen())
            ->assertRedirect(route('dosen.index'));

        $this->assertDatabaseHas('dosen', [
            'nidn' => '0512038501',
            'prodi_id' => $this->prodi->id,
        ]);
    }

    public function test_nidn_harus_unik(): void
    {
        Dosen::create($this->dataDosen());

        $this->actingAs($this->pengguna())
            ->post(route('dosen.store'), $this->dataDosen(['nama' => 'Dosen Lain']))
            ->assertSessionHasErrors('nidn');
    }

    public function test_pendidikan_terakhir_divalidasi(): void
    {
        $this->actingAs($this->pengguna())
            ->post(route('dosen.store'), $this->dataDosen(['pendidikan_terakhir' => 'S1']))
            ->assertSessionHasErrors('pendidikan_terakhir');
    }

    public function test_admin_dapat_mengubah_dan_menghapus_dosen(): void
    {
        $dosen = Dosen::create($this->dataDosen());

        $this->actingAs($this->pengguna())
            ->put(route('dosen.update', $dosen), $this->dataDosen(['jabatan_akademik' => 'Guru Besar']))
            ->assertRedirect(route('dosen.index'));

        $this->assertDatabaseHas('dosen', ['id' => $dosen->id, 'jabatan_akademik' => 'Guru Besar']);

        $this->actingAs($this->pengguna())
            ->delete(route('dosen.destroy', $dosen))
            ->assertRedirect(route('dosen.index'));

        $this->assertSoftDeleted('dosen', ['id' => $dosen->id]);
    }
}
