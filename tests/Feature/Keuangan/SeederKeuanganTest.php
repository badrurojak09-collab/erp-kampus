<?php

namespace Tests\Feature\Keuangan;

use App\Models\Beasiswa;
use App\Models\JenisTagihan;
use App\Models\Kuitansi;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederKeuanganTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_keuangan_mengisi_data_contoh(): void
    {
        $this->seed();

        $this->assertSame(4, JenisTagihan::count());
        $this->assertGreaterThan(20, Tagihan::count());
        $this->assertGreaterThan(0, Pembayaran::count());
        $this->assertGreaterThan(0, Kuitansi::count());
        $this->assertSame(2, Beasiswa::count());

        $this->assertNotNull(User::where('email', 'keuangan@kampus.test')->first());
        $this->assertTrue(User::where('email', 'keuangan@kampus.test')->first()->isAdminKeuangan());

        foreach (['belum_bayar', 'sebagian', 'lunas'] as $status) {
            $this->assertTrue(
                Tagihan::query()->where('status', $status)->exists(),
                'Tidak ada tagihan berstatus '.$status,
            );
        }

        // Tagihan semester lalu lewat jatuh tempo sehingga denda otomatis muncul.
        $this->assertTrue(Tagihan::query()->whereDate('jatuh_tempo', '<', today())->exists());
    }

    public function test_akun_demo_dapat_membuka_halaman_keuangan(): void
    {
        $this->seed();

        $keuangan = User::where('email', 'keuangan@kampus.test')->firstOrFail();

        foreach (['keuangan.tagihan.index', 'keuangan.pembayaran.index', 'keuangan.tunggakan.index', 'keuangan.laporan.index', 'keuangan.jenis-tagihan.index'] as $rute) {
            $this->actingAs($keuangan)->get(route($rute))->assertOk();
        }

        $mahasiswa = User::where('email', 'mahasiswa@kampus.test')->firstOrFail();
        $this->actingAs($mahasiswa)->get(route('keuangan.tagihan-saya.index'))->assertOk()->assertSee('Tagihan Saya');
        $this->actingAs($mahasiswa)->get(route('keuangan.kuitansi-saya.index'))->assertOk();

        $operator = User::where('email', 'operator.prodi@kampus.test')->firstOrFail();
        $this->actingAs($operator)->get(route('keuangan.tagihan.index'))->assertOk();
        $this->actingAs($operator)->get(route('keuangan.laporan.index'))->assertOk();

        $dosen = User::where('email', 'dosen@kampus.test')->firstOrFail();
        $this->actingAs($dosen)->get(route('keuangan.tagihan.index'))->assertForbidden();
    }

    public function test_laporan_seeder_tidak_kosong(): void
    {
        $this->seed();

        $keuangan = User::where('email', 'keuangan@kampus.test')->firstOrFail();

        $this->actingAs($keuangan)
            ->get(route('keuangan.laporan.index', [
                'dari' => now()->startOfYear()->toDateString(),
                'sampai' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Penerimaan per Bulan')
            ->assertDontSee('Tidak ada tagihan lewat jatuh tempo');
    }
}
