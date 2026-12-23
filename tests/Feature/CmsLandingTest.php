<?php

namespace Tests\Feature;

use App\Models\CmsArtikel;
use App\Models\CmsFasilitas;
use App\Models\CmsPengaturan;
use App\Models\CmsStatistik;
use App\Models\Fakultas;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_aman_dan_fallback_saat_data_cms_kosong(): void
    {
        $sistem = PengaturanSistem::aktif();
        $sistem->update([
            'nama_institusi' => 'Institut Mandiri',
            'jenis_perguruan_tinggi' => 'sekolah_tinggi',
            'tagline' => 'Tagline Fallback Aman',
        ]);

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Institut Mandiri')
            ->assertSee('Tagline Fallback Aman')
            ->assertSee('data-tema="hijau_hutan"', false)
            ->assertSee('--color-indigo-600: #234b39;', false)
            ->assertDontSee('Fakultas')
            ->assertSee(route('login'), false)
            ->assertSee(route('pmb.publik.create'), false);
    }

    public function test_pergantian_tema_sistem_langsung_berpengaruh_pada_beranda_dan_berita(): void
    {
        PengaturanSistem::aktif()->update(['tema_aksen' => 'biru_navy']);

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('data-tema="biru_navy"', false)
            ->assertSee('--tema-utama: #1f3a56;', false)
            ->assertSee('--color-indigo-600: #1f3a56;', false);

        $this->get(route('berita.index'))
            ->assertOk()
            ->assertSee('data-tema="biru_navy"', false)
            ->assertSee('--tema-utama: #1f3a56;', false);
    }

    public function test_hanya_super_admin_yang_dapat_mengakses_modul_cms(): void
    {
        $adminAkademik = $this->pengguna('admin_akademik');
        $dosen = $this->pengguna('dosen');

        foreach ([
            route('cms.pratinjau'),
            route('cms.pengaturan.edit'),
            route('cms.statistik.index'),
            route('cms.prodi.index'),
            route('cms.fasilitas.index'),
            route('cms.artikel.index'),
        ] as $url) {
            $this->actingAs($adminAkademik)->get($url)->assertForbidden();
            $this->actingAs($dosen)->get($url)->assertForbidden();
        }

        $superAdmin = $this->pengguna('super_admin');
        $this->actingAs($superAdmin)->get(route('cms.pratinjau'))->assertOk()->assertSee('Mode Pratinjau Landing Page');
        $this->actingAs($superAdmin)->get(route('cms.pengaturan.edit'))->assertOk();
        $this->actingAs($superAdmin)->get(route('cms.statistik.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('cms.prodi.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('cms.fasilitas.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('cms.artikel.index'))->assertOk();
    }

    public function test_super_admin_dapat_mengelola_pengaturan_statistik_prodi_dan_fasilitas(): void
    {
        Storage::fake('unggahan');
        $superAdmin = $this->pengguna('super_admin');

        $fakultas = Fakultas::create(['kode' => 'FT', 'nama' => 'Fakultas Teknik']);
        $prodiTampil = Prodi::create(['fakultas_id' => $fakultas->id, 'kode_prodi' => 'TI', 'nama' => 'Teknik Informatika', 'jenjang' => 'S1']);
        $prodiSembunyi = Prodi::create(['fakultas_id' => $fakultas->id, 'kode_prodi' => 'TM', 'nama' => 'Teknik Mesin', 'jenjang' => 'D3']);

        $this->actingAs($superAdmin)
            ->put(route('cms.pengaturan.update'), [
                'hero_kicker' => 'PMB 2027 Dibuka',
                'hero_judul' => 'Kampus Inovasi Nusantara',
                'hero_subjudul' => 'Menyiapkan pemimpin masa depan berdaya saing global.',
                'sambutan_nama' => 'Dr. Ratna Dewi',
                'sambutan_jabatan' => 'Rektor',
                'sambutan_kutipan' => 'Ilmu adalah lentera peradaban.',
                'sambutan_isi' => 'Selamat datang di kampus kami.',
                'footer_deskripsi' => 'Deskripsi footer kustom.',
                'footer_copyright' => '© :tahun :nama Uji',
                'footer_quick_links' => [
                    ['label' => 'PMB Sekarang', 'url' => '/pmb'],
                ],
                'hero_gambar' => UploadedFile::fake()->create('hero.jpg', 120, 'image/jpeg'),
                'tampil_statistik' => '1',
                'tampil_prodi' => '1',
                'tampil_sambutan' => '1',
                'tampil_fasilitas' => '1',
                'tampil_berita' => '1',
                'tampil_pengumuman' => '1',
                'tampil_cta_pmb' => '1',
            ])
            ->assertRedirect(route('cms.pengaturan.edit'))
            ->assertSessionHasNoErrors();

        $cms = CmsPengaturan::aktif()->fresh();
        $this->assertNotNull($cms->hero_gambar);
        Storage::disk('unggahan')->assertExists($cms->hero_gambar);

        $this->actingAs($superAdmin)
            ->post(route('cms.statistik.store'), [
                'label' => 'Alumni Berkarya',
                'sumber' => 'manual',
                'nilai' => '9.800',
                'suffix' => '+',
                'keterangan' => 'Tersebar di seluruh Indonesia',
                'urutan' => 1,
                'is_aktif' => '1',
            ])
            ->assertRedirect(route('cms.statistik.index'));

        $this->actingAs($superAdmin)
            ->put(route('cms.prodi.update', $prodiTampil), [
                'is_tampil' => '1',
                'is_unggulan' => '1',
                'deskripsi_singkat' => 'Fokus rekayasa perangkat lunak modern.',
                'urutan' => 1,
            ])
            ->assertRedirect(route('cms.prodi.index'));

        $this->actingAs($superAdmin)
            ->put(route('cms.prodi.update', $prodiSembunyi), [
                'is_tampil' => '0',
                'is_unggulan' => '0',
                'urutan' => 2,
            ])
            ->assertRedirect(route('cms.prodi.index'));

        $this->actingAs($superAdmin)
            ->post(route('cms.fasilitas.store'), [
                'nama' => 'Laboratorium AI Terpadu',
                'kategori' => 'Riset & Lab',
                'deskripsi' => 'Fasilitas komputasi mutakhir.',
                'urutan' => 1,
                'is_aktif' => '1',
            ])
            ->assertRedirect(route('cms.fasilitas.index'));

        auth()->logout();

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('PMB 2027 Dibuka')
            ->assertSee('Kampus Inovasi Nusantara')
            ->assertSee('Dr. Ratna Dewi')
            ->assertSee('9.800')
            ->assertSee('Alumni Berkarya')
            ->assertSee('Teknik Informatika')
            ->assertSee('Fokus rekayasa perangkat lunak modern.')
            ->assertDontSee('Teknik Mesin')
            ->assertSee('Laboratorium AI Terpadu')
            ->assertSee('Deskripsi footer kustom.')
            ->assertSee('PMB Sekarang');

        $this->assertDatabaseHas('cms_statistik', ['label' => 'Alumni Berkarya']);
        $this->assertDatabaseHas('cms_fasilitas', ['nama' => 'Laboratorium AI Terpadu']);
        $this->assertSame(1, CmsStatistik::count());
        $this->assertSame(1, CmsFasilitas::count());
    }

    public function test_berita_dan_agenda_draft_tersembunyi_sedangkan_publish_tampil_di_publik(): void
    {
        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->post(route('cms.artikel.store'), [
                'tipe' => 'berita',
                'status' => 'draft',
                'judul' => 'Berita Rahasia Draft',
                'isi' => 'Belum boleh tampil di publik.',
                'tanggal_publikasi' => now()->toDateString(),
            ])
            ->assertRedirect(route('cms.artikel.index'));

        $this->actingAs($superAdmin)
            ->post(route('cms.artikel.store'), [
                'tipe' => 'berita',
                'status' => 'publish',
                'judul' => 'Berita Publik Terbit',
                'ringkasan' => 'Ringkasan berita publik.',
                'isi' => 'Isi berita yang sudah dipublikasikan.',
                'tanggal_publikasi' => now()->toDateString(),
                'is_unggulan' => '1',
            ])
            ->assertRedirect(route('cms.artikel.index'));

        $this->actingAs($superAdmin)
            ->post(route('cms.artikel.store'), [
                'tipe' => 'agenda',
                'status' => 'publish',
                'judul' => 'Seminar Nasional Kampus',
                'isi' => 'Seminar terbuka untuk mahasiswa dan umum.',
                'tanggal_publikasi' => now()->toDateString(),
                'tanggal_acara' => now()->addDays(10)->toDateString(),
                'waktu_acara' => '09.00 WIB',
                'lokasi' => 'Auditorium Utama',
            ])
            ->assertRedirect(route('cms.artikel.index'));

        $draft = CmsArtikel::where('judul', 'Berita Rahasia Draft')->firstOrFail();
        $publish = CmsArtikel::where('judul', 'Berita Publik Terbit')->firstOrFail();

        auth()->logout();

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Berita Publik Terbit')
            ->assertSee('Seminar Nasional Kampus')
            ->assertDontSee('Berita Rahasia Draft');

        $this->get(route('berita.index'))
            ->assertOk()
            ->assertSee('Berita Publik Terbit')
            ->assertDontSee('Berita Rahasia Draft');

        $this->get(route('berita.show', $publish->slug))
            ->assertOk()
            ->assertSee('Berita Publik Terbit')
            ->assertSee('Isi berita yang sudah dipublikasikan.');

        $this->get(route('berita.show', $draft->slug))
            ->assertNotFound();
    }
}
