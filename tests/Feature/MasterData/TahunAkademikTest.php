<?php

namespace Tests\Feature\MasterData;

use App\Models\TahunAkademik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TahunAkademikTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dapat_menambah_tahun_akademik(): void
    {
        $this->actingAs($this->pengguna())
            ->post(route('tahun-akademik.store'), [
                'tahun' => '2026/2027',
                'semester' => 'ganjil',
                'is_aktif' => '1',
            ])
            ->assertRedirect(route('tahun-akademik.index'));

        $this->assertDatabaseHas('tahun_akademik', [
            'tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ]);
    }

    public function test_hanya_satu_tahun_akademik_yang_aktif(): void
    {
        $lama = TahunAkademik::create(['tahun' => '2025/2026', 'semester' => 'genap', 'is_aktif' => true]);

        $this->actingAs($this->pengguna())
            ->post(route('tahun-akademik.store'), [
                'tahun' => '2026/2027',
                'semester' => 'ganjil',
                'is_aktif' => '1',
            ]);

        $this->assertFalse($lama->fresh()->is_aktif);
        $this->assertSame(1, TahunAkademik::aktif()->count());
    }

    public function test_kombinasi_tahun_dan_semester_harus_unik(): void
    {
        TahunAkademik::create(['tahun' => '2026/2027', 'semester' => 'ganjil']);

        $this->actingAs($this->pengguna())
            ->post(route('tahun-akademik.store'), [
                'tahun' => '2026/2027',
                'semester' => 'ganjil',
            ])
            ->assertSessionHasErrors('tahun');
    }

    public function test_format_tahun_akademik_divalidasi(): void
    {
        $this->actingAs($this->pengguna())
            ->post(route('tahun-akademik.store'), [
                'tahun' => '2026',
                'semester' => 'ganjil',
            ])
            ->assertSessionHasErrors('tahun');
    }

    public function test_admin_dapat_mengubah_dan_menghapus_tahun_akademik(): void
    {
        $tahunAkademik = TahunAkademik::create(['tahun' => '2026/2027', 'semester' => 'ganjil']);

        $this->actingAs($this->pengguna())
            ->put(route('tahun-akademik.update', $tahunAkademik), [
                'tahun' => '2026/2027',
                'semester' => 'genap',
                'is_aktif' => '1',
            ])
            ->assertRedirect(route('tahun-akademik.index'));

        $this->assertDatabaseHas('tahun_akademik', [
            'id' => $tahunAkademik->id,
            'semester' => 'genap',
            'is_aktif' => true,
        ]);

        $this->actingAs($this->pengguna())
            ->delete(route('tahun-akademik.destroy', $tahunAkademik))
            ->assertRedirect(route('tahun-akademik.index'));

        $this->assertSoftDeleted('tahun_akademik', ['id' => $tahunAkademik->id]);
    }
}
