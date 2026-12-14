<?php

namespace Tests\Feature\MasterData;

use App\Models\Fakultas;
use App\Models\MataKuliah;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MataKuliahTest extends TestCase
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

    private function dataMataKuliah(array $ubah = []): array
    {
        return array_merge([
            'kode' => 'TI101',
            'nama' => 'Pengantar Teknologi Informasi',
            'sks' => 3,
            'semester' => 1,
            'prodi_id' => $this->prodi->id,
            'jenis' => 'wajib',
        ], $ubah);
    }

    public function test_admin_dapat_menambah_mata_kuliah(): void
    {
        $this->actingAs($this->pengguna())
            ->post(route('mata-kuliah.store'), $this->dataMataKuliah())
            ->assertRedirect(route('mata-kuliah.index'));

        $this->assertDatabaseHas('mata_kuliah', [
            'kode' => 'TI101',
            'sks' => 3,
            'jenis' => 'wajib',
        ]);
    }

    public function test_kode_mata_kuliah_harus_unik(): void
    {
        MataKuliah::create($this->dataMataKuliah());

        $this->actingAs($this->pengguna())
            ->post(route('mata-kuliah.store'), $this->dataMataKuliah(['nama' => 'Mata Kuliah Lain']))
            ->assertSessionHasErrors('kode');
    }

    public function test_sks_dan_semester_divalidasi(): void
    {
        $this->actingAs($this->pengguna())
            ->post(route('mata-kuliah.store'), $this->dataMataKuliah(['sks' => 9, 'semester' => 12]))
            ->assertSessionHasErrors(['sks', 'semester']);
    }

    public function test_admin_dapat_mengubah_dan_menghapus_mata_kuliah(): void
    {
        $mataKuliah = MataKuliah::create($this->dataMataKuliah());

        $this->actingAs($this->pengguna())
            ->put(route('mata-kuliah.update', $mataKuliah), $this->dataMataKuliah(['sks' => 4]))
            ->assertRedirect(route('mata-kuliah.index'));

        $this->assertDatabaseHas('mata_kuliah', ['id' => $mataKuliah->id, 'sks' => 4]);

        $this->actingAs($this->pengguna())
            ->delete(route('mata-kuliah.destroy', $mataKuliah))
            ->assertRedirect(route('mata-kuliah.index'));

        $this->assertSoftDeleted('mata_kuliah', ['id' => $mataKuliah->id]);
    }
}
