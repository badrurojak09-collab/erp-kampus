<?php

namespace Tests\Feature\Siakad;

use App\Models\BatasNilai;
use Database\Seeders\BatasNilaiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengaturanNilaiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(BatasNilaiSeeder::class);
    }

    public function test_admin_dapat_mengubah_batas_nilai(): void
    {
        $batas = BatasNilai::orderByDesc('batas_bawah')->pluck('batas_bawah', 'huruf')->all();
        $bobot = BatasNilai::orderByDesc('batas_bawah')->pluck('bobot_ipk', 'huruf')->all();
        $batas['A'] = 90;

        $this->actingAs($this->pengguna('admin_akademik'))
            ->put(route('pengaturan-nilai.update'), ['batas' => $batas, 'bobot' => $bobot])
            ->assertRedirect(route('pengaturan-nilai.index'));

        $this->assertSame(90.0, BatasNilai::where('huruf', 'A')->value('batas_bawah'));
    }

    public function test_batas_nilai_harus_menurun(): void
    {
        $batas = BatasNilai::orderByDesc('batas_bawah')->pluck('batas_bawah', 'huruf')->all();
        $bobot = BatasNilai::orderByDesc('batas_bawah')->pluck('bobot_ipk', 'huruf')->all();
        $batas['A'] = 50;

        $this->actingAs($this->pengguna('admin_akademik'))
            ->put(route('pengaturan-nilai.update'), ['batas' => $batas, 'bobot' => $bobot])
            ->assertSessionHasErrors('batas');
    }

    public function test_dosen_tidak_dapat_mengubah_pengaturan_nilai(): void
    {
        $this->actingAs($this->pengguna('dosen'))
            ->get(route('pengaturan-nilai.index'))
            ->assertForbidden();
    }
}
