<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AksesPeranTest extends TestCase
{
    use RefreshDatabase;

    public static function daftarPeran(): array
    {
        return [
            'super admin' => ['super_admin'],
            'admin akademik' => ['admin_akademik'],
            'operator prodi' => ['operator_prodi'],
            'dosen' => ['dosen'],
            'mahasiswa' => ['mahasiswa'],
        ];
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('fakultas.index'))->assertRedirect(route('login'));
    }

    #[DataProvider('daftarPeran')]
    public function test_semua_peran_dapat_membuka_dasbor(string $peran): void
    {
        $this->actingAs($this->pengguna($peran))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Akademik');
    }

    #[DataProvider('daftarPeran')]
    public function test_hanya_peran_internal_yang_dapat_melihat_master_data(string $peran): void
    {
        $bolehMelihat = in_array($peran, ['super_admin', 'admin_akademik', 'operator_prodi'], true);

        $respons = $this->actingAs($this->pengguna($peran))->get(route('mahasiswa.index'));

        if ($bolehMelihat) {
            $respons->assertOk();
        } else {
            $respons->assertForbidden();
        }
    }

    public function test_mahasiswa_tidak_dapat_membuka_form_tambah_fakultas(): void
    {
        $this->actingAs($this->pengguna('mahasiswa'))
            ->get(route('fakultas.create'))
            ->assertForbidden();
    }

    public function test_dosen_tidak_dapat_menyimpan_data_fakultas(): void
    {
        $this->actingAs($this->pengguna('dosen'))
            ->post(route('fakultas.store'), [
                'kode' => 'FT',
                'nama' => 'Fakultas Teknik',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('fakultas', 0);
    }

    public function test_operator_prodi_hanya_dapat_melihat_bukan_mengubah(): void
    {
        $operator = $this->pengguna('operator_prodi');

        $this->actingAs($operator)->get(route('fakultas.index'))->assertOk();
        $this->actingAs($operator)->get(route('fakultas.create'))->assertForbidden();
        $this->actingAs($operator)
            ->post(route('fakultas.store'), ['kode' => 'FT', 'nama' => 'Fakultas Teknik'])
            ->assertForbidden();
    }

    public function test_admin_akademik_dapat_membuka_form_tambah_master_data(): void
    {
        $this->actingAs($this->pengguna('admin_akademik'))
            ->get(route('fakultas.create'))
            ->assertOk();

        $this->actingAs($this->pengguna('super_admin'))
            ->get(route('mahasiswa.create'))
            ->assertOk();
    }
}
