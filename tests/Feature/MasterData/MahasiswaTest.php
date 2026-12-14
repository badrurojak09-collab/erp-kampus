<?php

namespace Tests\Feature\MasterData;

use App\Models\Fakultas;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MahasiswaTest extends TestCase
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

    private function dataMahasiswa(array $ubah = []): array
    {
        return array_merge([
            'nim' => '2023TI001',
            'nama' => 'Andi Saputra',
            'prodi_id' => $this->prodi->id,
            'angkatan' => 2023,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2005-03-14',
            'no_hp' => '081234567801',
            'email' => 'andi.saputra@student.kampus.ac.id',
            'status' => 'aktif',
        ], $ubah);
    }

    public function test_daftar_mahasiswa_dapat_dicari_dan_difilter(): void
    {
        Mahasiswa::create($this->dataMahasiswa());
        Mahasiswa::create($this->dataMahasiswa([
            'nim' => '2023TI002',
            'nama' => 'Rina Kartika',
            'jenis_kelamin' => 'P',
            'email' => 'rina.kartika@student.kampus.ac.id',
            'status' => 'cuti',
        ]));

        $this->actingAs($this->pengguna())
            ->get(route('mahasiswa.index', ['q' => 'Andi']))
            ->assertOk()
            ->assertSee('Andi Saputra')
            ->assertDontSee('Rina Kartika');

        $this->actingAs($this->pengguna())
            ->get(route('mahasiswa.index', ['status' => 'cuti']))
            ->assertOk()
            ->assertSee('Rina Kartika')
            ->assertDontSee('Andi Saputra');
    }

    public function test_admin_dapat_menambah_mahasiswa(): void
    {
        $this->actingAs($this->pengguna())
            ->post(route('mahasiswa.store'), $this->dataMahasiswa())
            ->assertRedirect(route('mahasiswa.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('mahasiswa', [
            'nim' => '2023TI001',
            'nama' => 'Andi Saputra',
            'prodi_id' => $this->prodi->id,
        ]);
    }

    public function test_nim_harus_unik(): void
    {
        Mahasiswa::create($this->dataMahasiswa());

        $this->actingAs($this->pengguna())
            ->post(route('mahasiswa.store'), $this->dataMahasiswa(['nama' => 'Mahasiswa Lain']))
            ->assertSessionHasErrors('nim');

        $this->assertSame(1, Mahasiswa::where('nim', '2023TI001')->count());
    }

    public function test_validasi_data_mahasiswa_lengkap(): void
    {
        $this->actingAs($this->pengguna())
            ->post(route('mahasiswa.store'), [
                'nim' => '',
                'nama' => '',
                'prodi_id' => 999,
                'angkatan' => 1999,
                'jenis_kelamin' => 'X',
                'tanggal_lahir' => now()->addDay()->format('Y-m-d'),
                'status' => 'tidak-dikenal',
            ])
            ->assertSessionHasErrors([
                'nim', 'nama', 'prodi_id', 'angkatan', 'jenis_kelamin', 'tanggal_lahir', 'status',
            ]);
    }

    public function test_admin_dapat_mengubah_mahasiswa(): void
    {
        $mahasiswa = Mahasiswa::create($this->dataMahasiswa());

        $this->actingAs($this->pengguna())
            ->put(route('mahasiswa.update', $mahasiswa), $this->dataMahasiswa([
                'nim' => '2023TI001',
                'nama' => 'Andi Saputra Putra',
                'status' => 'lulus',
            ]))
            ->assertRedirect(route('mahasiswa.index'));

        $this->assertDatabaseHas('mahasiswa', [
            'id' => $mahasiswa->id,
            'nama' => 'Andi Saputra Putra',
            'status' => 'lulus',
        ]);
    }

    public function test_admin_dapat_menghapus_mahasiswa(): void
    {
        $mahasiswa = Mahasiswa::create($this->dataMahasiswa());

        $this->actingAs($this->pengguna())
            ->delete(route('mahasiswa.destroy', $mahasiswa))
            ->assertRedirect(route('mahasiswa.index'));

        $this->assertSoftDeleted('mahasiswa', ['id' => $mahasiswa->id]);
    }
}
