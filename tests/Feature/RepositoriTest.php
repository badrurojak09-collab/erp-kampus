<?php

namespace Tests\Feature;

use App\Models\RepositoriKarya;
use App\Services\UnggahanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class RepositoriTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_unggah_berkas_lewat_service_tersimpan(): void
    {
        Storage::fake('unggahan');

        $prodi = $this->buatProdi();
        $mahasiswa = $this->buatMahasiswa($prodi);
        $user = $this->akunUntukMahasiswa($mahasiswa);

        $mock = Mockery::mock(UnggahanService::class);
        $mock->shouldReceive('simpan')->andReturn([
            'berhasil' => true,
            'driver' => 'gdrive',
            'penyimpanan' => 'gdrive',
            'path' => null,
            'file_id' => 'DRIVE123',
            'drive_id' => 'DRIVE123',
            'nama' => 'berkas.pdf',
            'mime' => 'application/pdf',
            'peringatan' => null,
        ]);
        $this->app->instance(UnggahanService::class, $mock);

        $this->actingAs($user)
            ->post(route('repositori.store'), [
                'jenis_karya' => 'skripsi',
                'judul' => 'Karya Uji',
                'sumber_file' => 'unggah',
                'file' => UploadedFile::fake()->create('berkas.pdf', 100, 'application/pdf'),
                'akses' => 'internal',
            ])
            ->assertRedirect();

        $karya = RepositoriKarya::first();
        $this->assertNotNull($karya);
        $this->assertSame('gdrive', $karya->file_penyimpanan);
        $this->assertSame('DRIVE123', $karya->file_drive_id);
    }

    public function test_simpan_link_drive_mengekstrak_file_id(): void
    {
        $prodi = $this->buatProdi();
        $mahasiswa = $this->buatMahasiswa($prodi);
        $user = $this->akunUntukMahasiswa($mahasiswa);

        $this->actingAs($user)
            ->post(route('repositori.store'), [
                'jenis_karya' => 'skripsi',
                'judul' => 'Karya Link',
                'sumber_file' => 'link',
                'link_url' => 'https://drive.google.com/file/d/ABC123/view',
                'akses' => 'internal',
            ])
            ->assertRedirect();

        $karya = RepositoriKarya::first();
        $this->assertSame('gdrive', $karya->link_jenis);
        $this->assertSame('ABC123', $karya->link_file_id);
    }

    public function test_link_folder_ditolak(): void
    {
        $prodi = $this->buatProdi();
        $mahasiswa = $this->buatMahasiswa($prodi);
        $user = $this->akunUntukMahasiswa($mahasiswa);

        $this->actingAs($user)
            ->post(route('repositori.store'), [
                'jenis_karya' => 'skripsi',
                'judul' => 'Karya Folder',
                'sumber_file' => 'link',
                'link_url' => 'https://drive.google.com/drive/folders/XYZ',
                'akses' => 'internal',
            ])
            ->assertSessionHasErrors('link_url');
    }

    public function test_verifikasi_menerbitkan_dan_menolak(): void
    {
        $prodi = $this->buatProdi();
        $mahasiswa = $this->buatMahasiswa($prodi);
        $pengunggah = $this->akunUntukMahasiswa($mahasiswa);

        $dosen = $this->buatDosen($prodi);
        $dosenUser = $this->akunUntukDosen($dosen);

        $karya = RepositoriKarya::create([
            'mahasiswa_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
            'jenis_karya' => 'skripsi',
            'judul' => 'Verifikasi',
            'sumber_file' => 'link',
            'link_url' => 'https://example.com/file.pdf',
            'link_jenis' => 'biasa',
            'status' => 'menunggu_verifikasi',
            'diunggah_oleh_id' => $pengunggah->id,
            'token_verifikasi' => 'TOKEN123',
        ]);

        // pembimbing not set, so admin verifies
        $admin = $this->pengguna('admin_akademik');

        $this->actingAs($admin)
            ->post(route('repositori.verifikasi', $karya), ['aksi' => 'terbit'])
            ->assertRedirect();

        $karya->refresh();
        $this->assertSame('terbit', $karya->status);

        $karya2 = RepositoriKarya::create([
            'mahasiswa_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
            'jenis_karya' => 'skripsi',
            'judul' => 'Tolak',
            'sumber_file' => 'link',
            'link_url' => 'https://example.com/file2.pdf',
            'link_jenis' => 'biasa',
            'status' => 'menunggu_verifikasi',
            'diunggah_oleh_id' => $pengunggah->id,
            'token_verifikasi' => 'TOKEN456',
        ]);

        $this->actingAs($admin)
            ->post(route('repositori.verifikasi', $karya2), ['aksi' => 'tolak', 'catatan_verifikasi' => 'Perbaiki'])
            ->assertRedirect();

        $karya2->refresh();
        $this->assertSame('ditolak', $karya2->status);
        $this->assertSame('Perbaiki', $karya2->catatan_verifikasi);
    }

    public function test_mahasiswa_lain_403(): void
    {
        $prodi = $this->buatProdi();
        $mhs1 = $this->buatMahasiswa($prodi);
        $mhs2 = $this->buatMahasiswa($prodi, ['nim' => '999']);
        $user1 = $this->akunUntukMahasiswa($mhs1);
        $user2 = $this->akunUntukMahasiswa($mhs2);

        $karya = RepositoriKarya::create([
            'mahasiswa_id' => $mhs1->id,
            'prodi_id' => $prodi->id,
            'jenis_karya' => 'skripsi',
            'judul' => 'Private',
            'sumber_file' => 'link',
            'link_url' => 'https://example.com/x.pdf',
            'link_jenis' => 'biasa',
            'status' => 'draft',
            'diunggah_oleh_id' => $user1->id,
            'token_verifikasi' => 'TOK',
        ]);

        $this->actingAs($user2)
            ->get(route('repositori.show', $karya))
            ->assertForbidden();
    }

    public function test_publik_hanya_terbit_publik_dan_embargo(): void
    {
        $prodi = $this->buatProdi();
        $mahasiswa = $this->buatMahasiswa($prodi);
        $user = $this->akunUntukMahasiswa($mahasiswa);

        RepositoriKarya::create([
            'mahasiswa_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
            'jenis_karya' => 'skripsi',
            'judul' => 'Publik Terbit',
            'sumber_file' => 'link',
            'link_url' => 'https://example.com/p.pdf',
            'link_jenis' => 'biasa',
            'status' => 'terbit',
            'akses' => 'publik',
            'diunggah_oleh_id' => $user->id,
            'token_verifikasi' => 'T1',
        ]);

        RepositoriKarya::create([
            'mahasiswa_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
            'jenis_karya' => 'skripsi',
            'judul' => 'Embargo',
            'sumber_file' => 'link',
            'link_url' => 'https://example.com/e.pdf',
            'link_jenis' => 'biasa',
            'status' => 'terbit',
            'akses' => 'publik',
            'embargo_sampai' => now()->addDays(10)->toDateString(),
            'diunggah_oleh_id' => $user->id,
            'token_verifikasi' => 'T2',
        ]);

        $this->get(route('repositori.publik.index'))
            ->assertOk()
            ->assertSee('Publik Terbit')
            ->assertDontSee('Embargo');
    }

    public function test_token_verifikasi(): void
    {
        $prodi = $this->buatProdi();
        $mahasiswa = $this->buatMahasiswa($prodi);
        $user = $this->akunUntukMahasiswa($mahasiswa);

        RepositoriKarya::create([
            'mahasiswa_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
            'jenis_karya' => 'skripsi',
            'judul' => 'Token Karya',
            'sumber_file' => 'link',
            'link_url' => 'https://example.com/t.pdf',
            'link_jenis' => 'biasa',
            'status' => 'terbit',
            'akses' => 'publik',
            'diunggah_oleh_id' => $user->id,
            'token_verifikasi' => 'VERIFYTOKEN',
        ]);

        $this->get(route('repositori.verifikasi.token', 'VERIFYTOKEN'))
            ->assertOk()
            ->assertSee('Token Karya');
    }

    public function test_pencarian_dan_filter(): void
    {
        $prodi = $this->buatProdi();
        $mahasiswa = $this->buatMahasiswa($prodi);
        $user = $this->akunUntukMahasiswa($mahasiswa);

        RepositoriKarya::create([
            'mahasiswa_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
            'jenis_karya' => 'skripsi',
            'judul' => 'Machine Learning Repository',
            'sumber_file' => 'link',
            'link_url' => 'https://example.com/ml.pdf',
            'link_jenis' => 'biasa',
            'status' => 'terbit',
            'akses' => 'publik',
            'diunggah_oleh_id' => $user->id,
            'token_verifikasi' => 'ML',
        ]);

        $this->get(route('repositori.publik.index', ['q' => 'Machine']))
            ->assertOk()
            ->assertSee('Machine Learning Repository');
    }

    public function test_viewer_iframe_drive_dan_stream_lokal(): void
    {
        Storage::fake('unggahan');
        $prodi = $this->buatProdi();
        $mahasiswa = $this->buatMahasiswa($prodi);
        $user = $this->akunUntukMahasiswa($mahasiswa);

        $driveKarya = RepositoriKarya::create([
            'mahasiswa_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
            'jenis_karya' => 'skripsi',
            'judul' => 'Drive Karya',
            'sumber_file' => 'link',
            'link_url' => 'https://drive.google.com/file/d/DRIVEID/view',
            'link_jenis' => 'gdrive',
            'link_file_id' => 'DRIVEID',
            'status' => 'terbit',
            'akses' => 'publik',
            'diunggah_oleh_id' => $user->id,
            'token_verifikasi' => 'D1',
        ]);

        $this->actingAs($user)
            ->get(route('repositori.viewer', $driveKarya))
            ->assertOk()
            ->assertSee('drive.google.com/file/d/DRIVEID/preview');

        Storage::disk('unggahan')->put('local.pdf', 'pdf-content');
        $lokalKarya = RepositoriKarya::create([
            'mahasiswa_id' => $mahasiswa->id,
            'prodi_id' => $prodi->id,
            'jenis_karya' => 'skripsi',
            'judul' => 'Lokal Karya',
            'sumber_file' => 'unggah',
            'file_penyimpanan' => 'lokal',
            'file_path' => 'local.pdf',
            'file_nama' => 'local.pdf',
            'file_mime' => 'application/pdf',
            'status' => 'terbit',
            'akses' => 'publik',
            'diunggah_oleh_id' => $user->id,
            'token_verifikasi' => 'L1',
        ]);

        $this->actingAs($user)
            ->get(route('repositori.stream', $lokalKarya))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="local.pdf"');
    }
}
