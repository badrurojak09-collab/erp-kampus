<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\PendaftaranPmb;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoIsiCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_isi_fresh_mengisi_data_utama(): void
    {
        $this->artisan('demo:isi', ['--fresh' => true])
            ->assertExitCode(0);

        $this->assertSame(10, Prodi::count());
        $this->assertSame(1000, Mahasiswa::where('status', 'aktif')->count());
        $this->assertSame(200, PendaftaranPmb::count());
    }

    public function test_demo_isi_tanpa_fresh_ditolak_jika_database_sudah_ada_data(): void
    {
        $this->artisan('demo:isi', ['--fresh' => true])
            ->assertExitCode(0);

        $this->artisan('demo:isi')
            ->assertExitCode(1);
    }
}
