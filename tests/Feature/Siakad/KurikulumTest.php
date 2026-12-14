<?php

namespace Tests\Feature\Siakad;

use App\Models\Kurikulum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class KurikulumTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_admin_dapat_menambah_kurikulum(): void
    {
        $prodi = $this->buatProdi();

        $this->actingAs($this->pengguna('admin_akademik'))
            ->post(route('kurikulum.store'), [
                'prodi_id' => $prodi->id,
                'nama' => 'Kurikulum 2026',
                'tahun_mulai' => 2026,
                'is_aktif' => '1',
            ])
            ->assertRedirect(route('kurikulum.index'));

        $this->assertDatabaseHas('kurikulum', [
            'prodi_id' => $prodi->id,
            'nama' => 'Kurikulum 2026',
            'is_aktif' => true,
        ]);
    }

    public function test_operator_prodi_tidak_dapat_menambah_kurikulum(): void
    {
        $prodi = $this->buatProdi();
        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $prodi->id]);

        $this->actingAs($operator)
            ->post(route('kurikulum.store'), [
                'prodi_id' => $prodi->id,
                'nama' => 'Kurikulum 2026',
                'tahun_mulai' => 2026,
            ])
            ->assertForbidden();
    }

    public function test_operator_prodi_hanya_melihat_kurikulum_prodinya(): void
    {
        $prodiSendiri = $this->buatProdi('TI');
        $prodiLain = $this->buatProdi('SI');

        Kurikulum::create(['prodi_id' => $prodiSendiri->id, 'nama' => 'Kurikulum TI', 'tahun_mulai' => 2023]);
        Kurikulum::create(['prodi_id' => $prodiLain->id, 'nama' => 'Kurikulum SI', 'tahun_mulai' => 2023]);

        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $prodiSendiri->id]);

        $this->actingAs($operator)
            ->get(route('kurikulum.index'))
            ->assertOk()
            ->assertSee('Kurikulum TI')
            ->assertDontSee('Kurikulum SI');
    }
}
