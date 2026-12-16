<?php

namespace Tests\Feature;

use App\Models\PengaturanSistem;
use App\Models\Pengumuman;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataPenunjang;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class BerandaDanKontenTest extends TestCase
{
    use MembuatDataPenunjang;
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_tamu_dapat_membuka_beranda_dengan_informasi_publik(): void
    {
        PengaturanSistem::aktif()->update([
            'nama_institusi' => 'Universitas Harapan Bangsa',
            'jenis_perguruan_tinggi' => 'universitas',
            'tagline' => 'Tagline Beranda Uji',
            'alamat' => 'Jl. Uji No. 1',
            'telepon' => '022-111222',
            'email' => 'info@harapan.test',
        ]);

        Prodi::create([
            'fakultas_id' => null,
            'kode_prodi' => 'TI',
            'nama' => 'Teknik Informatika',
            'jenjang' => 'S1',
        ]);

        $this->buatPengumuman([
            'judul' => 'Pengumuman Instansi Terbuka',
            'target' => 'semua',
            'status' => 'terbit',
        ]);

        $this->buatPengumuman([
            'judul' => 'Pengumuman Khusus Mahasiswa TI',
            'target' => 'prodi',
            'target_prodi_id' => Prodi::where('kode_prodi', 'TI')->value('id'),
            'status' => 'terbit',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Universitas Harapan Bangsa')
            ->assertSee('Tagline Beranda Uji')
            ->assertSee('Teknik Informatika')
            ->assertSee('Pengumuman Instansi Terbuka')
            ->assertDontSee('Pengumuman Khusus Mahasiswa TI')
            ->assertDontSee('Fakultas')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('pmb.publik.create').'"', false)
            ->assertSee('Masuk')
            ->assertSee('Daftar PMB');
    }

    public function test_pengguna_yang_sudah_login_diarahkan_ke_dasbor(): void
    {
        $this->actingAs($this->pengguna('mahasiswa'))
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_super_admin_dapat_mengubah_konten_website_dan_tampil_di_beranda(): void
    {
        Storage::fake('unggahan');

        $this->actingAs($this->pengguna('admin_akademik'))
            ->get(route('konten-website.edit'))
            ->assertForbidden();

        $this->actingAs($this->pengguna('admin_akademik'))
            ->put(route('konten-website.update'), ['nama_institusi' => 'Ilegal'])
            ->assertForbidden();

        $foto = UploadedFile::fake()->create('beranda.jpg', 100, 'image/jpeg');

        $this->actingAs($this->pengguna('super_admin'))
            ->put(route('konten-website.update'), [
                'nama_institusi' => 'Politeknik Nusantara',
                'jenis_perguruan_tinggi' => 'politeknik',
                'tagline' => 'Unggul dalam Terapan',
                'sambutan' => 'Selamat datang di Politeknik Nusantara.',
                'visi' => 'Visi baru politeknik.',
                'misi' => "Misi satu.\nMisi dua.",
                'sejarah' => 'Sejarah singkat politeknik.',
                'alamat' => 'Jl. Terapan No. 5',
                'telepon' => '022-999888',
                'email' => 'info@polinust.test',
                'sosial_media' => [
                    'instagram' => 'https://instagram.com/polinust',
                    'facebook' => '',
                ],
                'keunggulan' => "Lab lengkap\nDosen industri\nKelas kecil",
                'foto' => $foto,
            ])
            ->assertRedirect(route('konten-website.edit'))
            ->assertSessionHas('sukses');

        $sistem = PengaturanSistem::aktif()->fresh();
        $this->assertSame('Politeknik Nusantara', $sistem->nama_institusi);
        $this->assertSame('Unggul dalam Terapan', $sistem->tagline);
        $this->assertSame(['Lab lengkap', 'Dosen industri', 'Kelas kecil'], $sistem->keunggulan);
        $this->assertSame(['instagram' => 'https://instagram.com/polinust'], $sistem->sosial_media);
        $this->assertNotNull($sistem->foto);
        Storage::disk('unggahan')->assertExists($sistem->foto);

        auth()->logout();

        $this->get('/')
            ->assertOk()
            ->assertSee('Politeknik Nusantara')
            ->assertSee('Unggul dalam Terapan')
            ->assertSee('Visi baru politeknik.')
            ->assertSee('Misi satu.')
            ->assertSee('Sejarah singkat politeknik.')
            ->assertSee('Lab lengkap')
            ->assertSee('https://instagram.com/polinust')
            ->assertSee('Instagram');
    }

    public function test_admin_umum_dapat_membuat_pengumuman_multi_target(): void
    {
        $fakultasTeknik = $this->buatFakultas('FT');
        $fakultasEkonomi = $this->buatFakultas('FEB');
        $prodiTi = $this->buatProdi('TI', $fakultasTeknik);
        $prodiSi = $this->buatProdi('SI', $fakultasEkonomi);

        $tahun = $this->buatTahunAkademik();
        $dosen = $this->buatDosen($prodiTi);
        $mataKuliah = $this->buatMataKuliah($prodiTi);
        $kelas = $this->buatKelas($mataKuliah, $tahun, $dosen);

        $mahasiswaTi = $this->buatMahasiswa($prodiTi);
        $this->krsDisetujui($mahasiswaTi, $tahun, [$kelas]);
        $akunTi = $this->akunUntukMahasiswa($mahasiswaTi);

        $mahasiswaSi = $this->buatMahasiswa($prodiSi);
        $akunSi = $this->akunUntukMahasiswa($mahasiswaSi);

        $admin = $this->pengguna('admin_umum');

        $this->actingAs($admin)
            ->post(route('pengumuman.kelola.store'), [
                'judul' => 'Pengumuman Multi Target',
                'isi' => 'Isi pengumuman dengan beberapa target pembaca.',
                'fakultas_ids' => [$fakultasTeknik->id],
                'prodi_ids' => [$prodiTi->id],
                'kelas_ids' => [$kelas->id],
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_berakhir' => now()->addWeek()->toDateString(),
                'status' => 'terbit',
            ])
            ->assertRedirect(route('pengumuman.kelola.index'))
            ->assertSessionHasNoErrors();

        $pengumuman = Pengumuman::where('judul', 'Pengumuman Multi Target')->firstOrFail();
        $this->assertSame('multi', $pengumuman->target);
        $this->assertSame(3, $pengumuman->targets()->count());
        $this->assertCount(1, $pengumuman->fakultasTujuan);
        $this->assertSame($fakultasTeknik->id, $pengumuman->fakultasTujuan->first()->id);

        $this->actingAs($akunTi)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertSee('Pengumuman Multi Target');

        $this->actingAs($akunSi)
            ->get(route('pengumuman.index'))
            ->assertOk()
            ->assertDontSee('Pengumuman Multi Target');

        // Pengumuman target khusus tidak tampil di landing publik.
        auth()->logout();

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Pengumuman Multi Target');

        // Update ke seluruh institusi menghapus target khusus dan tampil di publik.
        $this->actingAs($admin)
            ->put(route('pengumuman.kelola.update', $pengumuman), [
                'judul' => 'Pengumuman Untuk Publik',
                'isi' => 'Isi pengumuman yang sekarang untuk seluruh institusi.',
                'semua' => '1',
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_berakhir' => now()->addWeek()->toDateString(),
                'status' => 'terbit',
            ])
            ->assertRedirect(route('pengumuman.kelola.index'))
            ->assertSessionHasNoErrors();

        $pengumuman->refresh();
        $this->assertSame('semua', $pengumuman->target);
        $this->assertSame(0, $pengumuman->targets()->count());

        auth()->logout();

        $this->get('/')
            ->assertOk()
            ->assertSee('Pengumuman Untuk Publik');
    }

    public function test_halaman_admin_pmb_menampilkan_url_pendaftaran_dan_tombol_salin(): void
    {
        $adminPmb = $this->pengguna('admin_pmb');
        $url = route('pmb.publik.create');

        $this->actingAs($adminPmb)
            ->get(route('pmb.pengaturan.edit'))
            ->assertOk()
            ->assertSee($url)
            ->assertSee('Salin URL');

        $this->actingAs($adminPmb)
            ->get(route('pmb.pendaftaran.index'))
            ->assertOk()
            ->assertSee($url)
            ->assertSee('Salin URL');
    }

    public function test_validasi_pengumuman_tanpa_target_menghasilkan_kesalahan(): void
    {
        $this->actingAs($this->pengguna('admin_umum'))
            ->post(route('pengumuman.kelola.store'), [
                'judul' => 'Tanpa Target',
                'isi' => 'Isi pengumuman tanpa target pembaca.',
                'tanggal_mulai' => now()->toDateString(),
                'tanggal_berakhir' => now()->addWeek()->toDateString(),
                'status' => 'terbit',
            ])
            ->assertSessionHasErrors('target');
    }
}
