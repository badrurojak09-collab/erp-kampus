<?php

namespace Tests\Feature\Penunjang;

use App\Models\AnggotaPerpustakaan;
use App\Models\Aset;
use App\Models\Buku;
use App\Models\MutasiAset;
use App\Models\Peminjaman;
use App\Models\PengaturanPerpustakaan;
use App\Models\Pengumuman;
use App\Models\Surat;
use App\Models\User;
use Database\Seeders\AnggotaPerpustakaanSeeder;
use Database\Seeders\AsetSeeder;
use Database\Seeders\BukuSeeder;
use Database\Seeders\PeminjamanSeeder;
use Database\Seeders\PengaturanPerpustakaanSeeder;
use Database\Seeders\PengumumanSeeder;
use Database\Seeders\SuratSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederPenunjangTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_penunjang_mengisi_data_contoh(): void
    {
        $this->seed();

        $this->assertSame(12, Buku::count());
        $this->assertSame(9, AnggotaPerpustakaan::count());
        $this->assertSame(6, Peminjaman::count());
        $this->assertGreaterThanOrEqual(1, Peminjaman::terlambat()->count());
        $this->assertGreaterThan(0, Peminjaman::where('status', 'dikembalikan')->where('denda', '>', 0)->count());
        $this->assertSame(1, PengaturanPerpustakaan::count());

        $this->assertSame(12, Aset::count());
        $this->assertGreaterThan(0, Aset::where('kondisi', 'rusak_berat')->count());
        $this->assertGreaterThan(0, Aset::where('status', 'dihapuskan')->count());
        $this->assertGreaterThanOrEqual(4, MutasiAset::count());

        $this->assertSame(5, Surat::where('jenis', 'masuk')->count());
        $this->assertSame(5, Surat::where('jenis', 'keluar')->count());
        $this->assertSame(5, Surat::whereNotNull('nomor_urut')->distinct('nomor_surat')->count());

        $this->assertGreaterThanOrEqual(1, Pengumuman::aktif()->where('status', 'terbit')->count());
        $this->assertGreaterThanOrEqual(1, Pengumuman::where('status', 'draf')->count());
    }

    public function test_seeder_penunjang_dapat_dijalankan_ulang_tanpa_duplikat(): void
    {
        $this->seed();

        $this->seed(PengaturanPerpustakaanSeeder::class);
        $this->seed(BukuSeeder::class);
        $this->seed(AnggotaPerpustakaanSeeder::class);
        $this->seed(PeminjamanSeeder::class);
        $this->seed(AsetSeeder::class);
        $this->seed(SuratSeeder::class);
        $this->seed(PengumumanSeeder::class);

        $this->assertSame(12, Buku::count());
        $this->assertSame(9, AnggotaPerpustakaan::count());
        $this->assertSame(6, Peminjaman::count());
        $this->assertSame(12, Aset::count());
        $this->assertSame(10, Surat::count());
        $this->assertSame(6, Pengumuman::count());
    }

    public function test_akun_demo_dan_halaman_penunjang_dapat_dibuka(): void
    {
        $this->seed();

        $pustakawan = User::where('email', 'pustakawan@kampus.test')->firstOrFail();
        $this->assertTrue($pustakawan->isPustakawan());

        foreach ([
            'perpustakaan.buku.index',
            'perpustakaan.anggota.index',
            'perpustakaan.peminjaman.index',
            'perpustakaan.pengaturan.edit',
            'perpustakaan.katalog.index',
            'pengumuman.index',
        ] as $rute) {
            $this->actingAs($pustakawan)->get(route($rute))->assertOk();
        }

        $this->actingAs($pustakawan)->get(route('perpustakaan.peminjaman.create'))->assertOk();
        $this->actingAs($pustakawan)->get(route('perpustakaan.peminjaman.index'))->assertSee('Terlambat');
        $this->actingAs($pustakawan)->get(route('inventaris.aset.index'))->assertForbidden();

        $adminUmum = User::where('email', 'umum@kampus.test')->firstOrFail();
        $this->assertTrue($adminUmum->isAdminUmum());

        foreach ([
            'inventaris.aset.index',
            'inventaris.laporan.index',
            'surat.index',
            'surat.template.form',
            'pengumuman.kelola.index',
            'pengumuman.index',
        ] as $rute) {
            $this->actingAs($adminUmum)->get(route($rute))->assertOk();
        }

        $this->actingAs($adminUmum)->get(route('inventaris.laporan.index'))
            ->assertSee('Elektronik')
            ->assertSee('Rp');
        $this->actingAs($adminUmum)->get(route('perpustakaan.buku.index'))->assertForbidden();

        $dosen = User::where('email', 'dosen@kampus.test')->firstOrFail();
        $this->actingAs($dosen)->get(route('perpustakaan.katalog.index'))
            ->assertOk()
            ->assertSee('Algoritma dan Pemrograman');
        $this->actingAs($dosen)->get(route('perpustakaan.pinjaman-saya.index'))->assertOk();
        $this->actingAs($dosen)->get(route('pengumuman.index'))->assertOk()->assertSee('Pelatihan Peningkatan Kompetensi Dosen');
        $this->actingAs($dosen)->get(route('perpustakaan.buku.index'))->assertForbidden();
        $this->actingAs($dosen)->get(route('surat.index'))->assertForbidden();

        $mahasiswa = User::where('email', 'mahasiswa@kampus.test')->firstOrFail();
        $this->actingAs($mahasiswa)->get(route('perpustakaan.katalog.index'))->assertOk();
        $this->actingAs($mahasiswa)->get(route('perpustakaan.pinjaman-saya.index'))
            ->assertOk()
            ->assertSee('Jaringan Komputer');
        $this->actingAs($mahasiswa)->get(route('pengumuman.index'))
            ->assertOk()
            ->assertSee('Jadwal Ujian Akhir Semester Ganjil')
            ->assertSee('Pendaftaran Beasiswa Prestasi')
            ->assertDontSee('Pelatihan Peningkatan Kompetensi Dosen');
    }

    public function test_dashboard_menampilkan_ringkasan_penunjang_dan_pengumuman_sesuai_target(): void
    {
        $this->seed();

        $mahasiswa = User::where('email', 'mahasiswa@kampus.test')->firstOrFail();

        $this->actingAs($mahasiswa)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Akademik')
            ->assertSee('Ringkasan Penunjang')
            ->assertSee('Pinjaman Aktif')
            ->assertSee('terlambat')
            ->assertSee('Aset Aktif')
            ->assertSee('Surat Bulan Ini')
            ->assertSee('Pengumuman Aktif')
            ->assertSee('Jadwal Ujian Akhir Semester Ganjil')
            ->assertSee('Pengisian KRS Semester Genap Teknik Informatika')
            ->assertDontSee('Pelatihan Peningkatan Kompetensi Dosen')
            ->assertDontSee('Rapat Koordinasi Akhir Tahun');
    }
}
