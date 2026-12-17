<?php

namespace Tests\Feature;

use App\Models\PengaturanSistem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Batch5Test extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $tambahan
     * @return array<string, mixed>
     */
    private function dataPengaturan(array $tambahan = []): array
    {
        return array_merge([
            'nama_institusi' => 'Kampus Tema',
            'jenis_perguruan_tinggi' => 'universitas',
            'format_nim' => '{tahun}{kode_prodi}{urut}',
            'denda_perpustakaan' => 1000,
        ], $tambahan);
    }

    public function test_tema_default_adalah_hijau_hutan_dan_dipakai_layout_serta_landing_page(): void
    {
        $this->assertSame('hijau_hutan', config('tema.default'));
        $this->assertGreaterThanOrEqual(4, count(PengaturanSistem::pilihanTema()));

        $sistem = PengaturanSistem::aktif();
        $this->assertSame('hijau_hutan', $sistem->tema_aksen);
        $tema = PengaturanSistem::temaAktif($sistem);
        $this->assertSame('hijau_hutan', $tema['kunci']);
        $this->assertSame('Hijau Hutan', $tema['label']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-tema="hijau_hutan"', false)
            ->assertSee('--tema-latar: #f5efe3;', false)
            ->assertSee('--color-indigo-600: #234b39;', false);

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('data-tema="hijau_hutan"', false)
            ->assertSee('--color-indigo-600: #234b39;', false);
    }

    public function test_super_admin_dapat_menyimpan_tema_dan_tema_langsung_berlaku_global(): void
    {
        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('pengaturan-sistem.edit'))
            ->assertOk()
            ->assertSee('Tema Tampilan')
            ->assertSee('Hijau Hutan')
            ->assertSee('Biru Navy')
            ->assertSee('Marun')
            ->assertSee('Ungu')
            ->assertSee('Cokelat')
            ->assertSee('#6B2737', false);

        $this->actingAs($superAdmin)
            ->put(route('pengaturan-sistem.update'), $this->dataPengaturan(['tema_aksen' => 'marun']))
            ->assertRedirect(route('pengaturan-sistem.edit'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertSame('marun', PengaturanSistem::aktif()->tema_aksen);

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-tema="marun"', false)
            ->assertSee('--color-indigo-600: #6b2737;', false)
            ->assertSee('--color-indigo-700: #551d2a;', false)
            ->assertDontSee('--color-indigo-600: #234b39;', false);

        auth()->logout();

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('data-tema="marun"', false)
            ->assertSee('--color-indigo-600: #6b2737;', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-tema="marun"', false)
            ->assertSee('--color-indigo-600: #6b2737;', false);
    }

    public function test_tema_tidak_dikenal_ditolak_dan_tidak_mengubah_pengaturan(): void
    {
        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->put(route('pengaturan-sistem.update'), $this->dataPengaturan(['tema_aksen' => 'neon']))
            ->assertSessionHasErrors('tema_aksen');

        $this->assertSame('hijau_hutan', PengaturanSistem::aktif()->tema_aksen);
    }

    public function test_menu_akun_super_admin_ada_di_drawer_mobile_layout(): void
    {
        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="menu-samping"', false)
            ->assertSee('data-menu-toggle', false)
            ->assertSee('aria-controls="menu-samping"', false)
            ->assertSee('aria-label="Buka menu"', false)
            ->assertSee('lg:translate-x-0', false)
            ->assertSeeInOrder([
                'Menu utama',
                'Ubah Kata Sandi',
                'Pengaturan Sistem',
                'Konten Website',
                'Backup Database',
            ])
            ->assertSee(route('password.edit'), false)
            ->assertSee(route('pengaturan-sistem.edit'), false)
            ->assertSee(route('konten-website.edit'), false)
            ->assertSee(route('backup.index'), false);
    }

    public function test_menu_akun_non_super_admin_tetap_ada_tanpa_menu_khusus_super_admin(): void
    {
        $adminAkademik = $this->pengguna('admin_akademik');

        $this->actingAs($adminAkademik)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ubah Kata Sandi')
            ->assertDontSee('Pengaturan Sistem')
            ->assertDontSee('Konten Website')
            ->assertDontSee('Backup Database')
            ->assertSee('Impor Data')
            ->assertSee('Mahasiswa');
    }

    public function test_halaman_tabel_memakai_wrapper_scroll_horizontal_untuk_layar_kecil(): void
    {
        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('pengaturan-nilai.index'))
            ->assertOk()
            ->assertSee('overflow-x-auto', false);
    }
}
