<?php

namespace Tests\Feature;

use App\Models\PengaturanPerpustakaan;
use App\Models\PengaturanSistem;
use App\Models\TahunAkademik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PengaturanSistemTest extends TestCase
{
    use RefreshDatabase;

    private ?string $folderBackup = null;

    protected function tearDown(): void
    {
        if ($this->folderBackup !== null && is_dir($this->folderBackup)) {
            File::deleteDirectory($this->folderBackup);
        }

        parent::tearDown();
    }

    public function test_hanya_super_admin_yang_dapat_membuka_pengaturan_sistem(): void
    {
        $this->get(route('pengaturan-sistem.edit'))->assertRedirect(route('login'));

        $this->actingAs($this->pengguna('admin_akademik'))
            ->get(route('pengaturan-sistem.edit'))
            ->assertForbidden();

        $this->actingAs($this->pengguna('operator_prodi'))
            ->put(route('pengaturan-sistem.update'), ['nama_institusi' => 'X'])
            ->assertForbidden();

        $this->actingAs($this->pengguna('super_admin'))
            ->get(route('pengaturan-sistem.edit'))
            ->assertOk()
            ->assertSee('Nama Institusi');
    }

    public function test_super_admin_menyimpan_pengaturan_dan_identitas_dipakai_di_halaman(): void
    {
        $tahunLama = TahunAkademik::create(['tahun' => '2025/2026', 'semester' => 'genap', 'is_aktif' => true]);
        $tahunBaru = TahunAkademik::create(['tahun' => '2026/2027', 'semester' => 'ganjil', 'is_aktif' => false]);

        $this->actingAs($this->pengguna('super_admin'))
            ->put(route('pengaturan-sistem.update'), [
                'nama_institusi' => 'Politeknik Nusantara',
                'jenis_perguruan_tinggi' => 'politeknik',
                'alamat' => 'Jl. Merdeka No. 10, Bandung',
                'telepon' => '022-123456',
                'email' => 'info@polinust.test',
                'format_nim' => '{tahun}{kode_prodi}{urut}',
                'tahun_akademik_id' => $tahunBaru->id,
                'denda_perpustakaan' => 2500,
            ])
            ->assertRedirect(route('pengaturan-sistem.edit'))
            ->assertSessionHas('sukses');

        $sistem = PengaturanSistem::aktif();
        $this->assertSame('Politeknik Nusantara', $sistem->nama_institusi);
        $this->assertSame('politeknik', $sistem->jenis_perguruan_tinggi);
        $this->assertSame('Politeknik', $sistem->label_jenis);
        $this->assertSame('Jl. Merdeka No. 10, Bandung', $sistem->alamat);

        $this->assertFalse($tahunLama->fresh()->is_aktif);
        $this->assertTrue($tahunBaru->fresh()->is_aktif);

        // Denda perpustakaan default mengikuti pengaturan sistem.
        $this->assertEquals(2500, PengaturanPerpustakaan::aktif()->denda_per_hari);

        // Nama institusi dan jenisnya tampil di halaman login.
        auth()->logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Politeknik Nusantara')
            ->assertSee('Politeknik');
    }

    public function test_validasi_format_nim_harus_memuat_urut(): void
    {
        $this->actingAs($this->pengguna('super_admin'))
            ->put(route('pengaturan-sistem.update'), [
                'nama_institusi' => 'Kampus Uji',
                'jenis_perguruan_tinggi' => 'universitas',
                'format_nim' => '{tahun}',
                'denda_perpustakaan' => 1000,
            ])
            ->assertSessionHasErrors('format_nim');
    }

    public function test_backup_hanya_untuk_super_admin_dan_dapat_dibuat_dan_diunduh(): void
    {
        $this->folderBackup = storage_path('framework/testing/backup-'.uniqid());
        config(['backup.path' => $this->folderBackup]);

        $this->actingAs($this->pengguna('admin_keuangan'))
            ->get(route('backup.index'))
            ->assertForbidden();

        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('backup.index'))
            ->assertOk()
            ->assertSee('Belum ada berkas backup');

        $this->actingAs($superAdmin)
            ->post(route('backup.store'))
            ->assertRedirect(route('backup.index'))
            ->assertSessionHas('sukses');

        $berkas = glob($this->folderBackup.'/backup-*.sql.gz') ?: [];
        $this->assertCount(1, $berkas);
        $this->assertGreaterThan(0, filesize($berkas[0]));

        $isi = gzdecode((string) file_get_contents($berkas[0]));
        $this->assertStringContainsString('CREATE TABLE', $isi);

        $nama = basename($berkas[0]);

        $this->actingAs($superAdmin)
            ->get(route('backup.index'))
            ->assertOk()
            ->assertSee($nama);

        $this->actingAs($superAdmin)
            ->get(route('backup.download', $nama))
            ->assertOk();

        $this->actingAs($superAdmin)
            ->get(route('backup.download', '../.env'))
            ->assertNotFound();
    }

    public function test_halaman_pengaturan_sistem_tidak_ada_form_bersarang_dan_simpan_berhasil(): void
    {
        $response = $this->actingAs($this->pengguna('super_admin'))
            ->get(route('pengaturan-sistem.edit'));

        $response->assertOk()->assertSee('Simpan Pengaturan');

        $html = $response->getContent();
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(0, $xpath->query('//form//form')->length, 'Halaman Pengaturan Sistem masih memiliki form bersarang.');

        $this->actingAs($this->pengguna('super_admin'))
            ->put(route('pengaturan-sistem.update'), [
                'nama_institusi' => 'Kampus Uji Form',
                'jenis_perguruan_tinggi' => 'universitas',
                'format_nim' => '{tahun}{kode_prodi}{urut}',
                'dokumen_tampilkan_logo' => '1',
                'denda_perpustakaan' => 1000,
            ])
            ->assertRedirect(route('pengaturan-sistem.edit'))
            ->assertSessionHas('sukses');

        $sistem = PengaturanSistem::aktif()->fresh();
        $this->assertSame('Kampus Uji Form', $sistem->nama_institusi);
        $this->assertTrue((bool) $sistem->dokumen_tampilkan_logo);
    }

    public function test_perintah_artisan_backup_database_membuat_arsip(): void
    {
        $this->folderBackup = storage_path('framework/testing/backup-'.uniqid());
        config(['backup.path' => $this->folderBackup]);

        $this->artisan('backup:database')->assertSuccessful();

        $berkas = glob($this->folderBackup.'/backup-*.sql.gz') ?: [];
        $this->assertCount(1, $berkas);
    }

    public function test_tema_dasbor_dapat_disimpan(): void
    {
        foreach (['standar', 'kaca_halus', 'kaca_penuh'] as $tema) {
            $this->actingAs($this->pengguna('super_admin'))
                ->put(route('pengaturan-sistem.update'), [
                    'nama_institusi' => 'Kampus Uji Kaca',
                    'jenis_perguruan_tinggi' => 'universitas',
                    'format_nim' => '{tahun}{kode_prodi}{urut}',
                    'denda_perpustakaan' => 1000,
                    'tema_dasbor' => $tema,
                ])
                ->assertRedirect(route('pengaturan-sistem.edit'))
                ->assertSessionHas('sukses');

            $this->assertSame($tema, PengaturanSistem::aktif()->fresh()->tema_dasbor);
        }
    }

    public function test_tema_dasbor_tidak_dikenal_ditolak(): void
    {
        $this->actingAs($this->pengguna('super_admin'))
            ->put(route('pengaturan-sistem.update'), [
                'nama_institusi' => 'Kampus Uji Kaca',
                'jenis_perguruan_tinggi' => 'universitas',
                'format_nim' => '{tahun}{kode_prodi}{urut}',
                'denda_perpustakaan' => 1000,
                'tema_dasbor' => 'cair',
            ])
            ->assertSessionHasErrors('tema_dasbor');
    }
}
