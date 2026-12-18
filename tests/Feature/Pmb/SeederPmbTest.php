<?php

namespace Tests\Feature\Pmb;

use App\Models\AkreditasiInstitusi;
use App\Models\AkreditasiProdi;
use App\Models\GelombangPmb;
use App\Models\JalurPmb;
use App\Models\Mahasiswa;
use App\Models\PendaftaranPmb;
use App\Models\PengaturanPmb;
use App\Models\User;
use Database\Seeders\AkreditasiSeeder;
use Database\Seeders\GelombangPmbSeeder;
use Database\Seeders\JalurPmbSeeder;
use Database\Seeders\PendaftaranPmbSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederPmbTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_pmb_mengisi_gelombang_jalur_calon_dan_akreditasi(): void
    {
        $this->seed();

        $admin = User::where('email', 'pmb@kampus.test')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole('admin_pmb'));

        $this->assertSame(3, GelombangPmb::count());
        $this->assertSame(4, JalurPmb::count());
        $this->assertGreaterThanOrEqual(4, AkreditasiProdi::count());
        $this->assertGreaterThanOrEqual(1, AkreditasiInstitusi::count());

        $this->assertGreaterThanOrEqual(10, PendaftaranPmb::count());

        foreach (array_keys(PendaftaranPmb::STATUS) as $status) {
            $this->assertTrue(
                PendaftaranPmb::where('status', $status)->exists(),
                "Seeder tidak punya calon berstatus {$status}.",
            );
        }

        $daftarUlang = PendaftaranPmb::where('status', 'daftar_ulang')->firstOrFail();
        $this->assertSame('2026TI001', $daftarUlang->nim);
        $this->assertSame('lunas', $daftarUlang->status_pembayaran);
        $this->assertNotNull($daftarUlang->mahasiswa_id);

        $mahasiswa = Mahasiswa::findOrFail($daftarUlang->mahasiswa_id);
        $this->assertSame('2026TI001', $mahasiswa->nim);
        $this->assertSame(2026, $mahasiswa->angkatan);
        $this->assertNotNull($mahasiswa->user_id);
        $this->assertTrue($mahasiswa->user->hasRole('mahasiswa'));

        $this->assertNotNull(PengaturanPmb::aktif()->daftar_ulang_selesai);
        $this->assertGreaterThan(0, AkreditasiProdi::akanKedaluwarsa()->count());
        $this->assertTrue(AkreditasiProdi::all()->contains(fn (AkreditasiProdi $a) => $a->status_kedaluwarsa === 'segera'));
    }

    public function test_halaman_laporan_dan_pmb_tidak_kosong_setelah_seeding(): void
    {
        $this->seed();

        $admin = User::where('email', 'pmb@kampus.test')->firstOrFail();
        $this->actingAs($admin);

        $this->get(route('pmb.gelombang.index'))->assertOk()->assertSee('Gelombang 1 2026');
        $this->get(route('pmb.jalur.index'))->assertOk()->assertSee('Reguler');
        $this->get(route('pmb.pendaftaran.index'))->assertOk()->assertSee('Andi Pratama');
        $this->get(route('pmb.seleksi.index'))->assertOk()->assertSee('Andi Pratama');
        $this->get(route('pmb.pengaturan.edit'))->assertOk();
        $this->get(route('akreditasi.index'))->assertOk()->assertSee('Teknik Informatika')->assertSee('Segera Berakhir');
        $this->get(route('pmb.laporan.index'))
            ->assertOk()
            ->assertSee('Teknik Informatika')
            ->assertSee('Data Mahasiswa', false);

        $csvMahasiswa = $this->get(route('pmb.laporan.mahasiswa-csv'));
        $csvMahasiswa->assertOk();
        $this->assertStringContainsString('2026TI001', $csvMahasiswa->streamedContent());

        $csvDosen = $this->get(route('pmb.laporan.dosen-csv'));
        $csvDosen->assertOk();
        $this->assertNotSame('', trim($csvDosen->streamedContent()));

        $csvProdi = $this->get(route('pmb.laporan.prodi-csv'));
        $csvProdi->assertOk();
        $this->assertStringContainsString('Teknik Informatika', $csvProdi->streamedContent());
    }

    public function test_seeder_pmb_aman_dijalankan_ulang(): void
    {
        $this->seed();

        $jumlahPendaftaran = PendaftaranPmb::count();
        $jumlahMahasiswa = Mahasiswa::count();

        $this->seed([
            GelombangPmbSeeder::class,
            JalurPmbSeeder::class,
            AkreditasiSeeder::class,
            PendaftaranPmbSeeder::class,
        ]);

        $this->assertSame($jumlahPendaftaran, PendaftaranPmb::count());
        $this->assertSame($jumlahMahasiswa, Mahasiswa::count());
        $this->assertSame(3, GelombangPmb::count());
        $this->assertSame(4, JalurPmb::count());
        $this->assertGreaterThanOrEqual(4, AkreditasiProdi::count());
    }
}
