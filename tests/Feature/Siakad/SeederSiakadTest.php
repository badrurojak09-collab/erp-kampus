<?php

namespace Tests\Feature\Siakad;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use App\Models\User;
use App\Services\PenilaianService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederSiakadTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_siakad_mengisi_data_contoh(): void
    {
        $this->seed();

        $this->assertSame(4, Kurikulum::count());
        $this->assertSame(11, Kelas::count());
        $this->assertTrue(Krs::where('status', 'diajukan')->exists());
        $this->assertTrue(Krs::where('status', 'disetujui')->exists());
        $this->assertTrue(Krs::where('status', 'draf')->exists());
        // 9 presensi semester lalu + 4 presensi contoh semester aktif (batch 10).
        $this->assertSame(13, Absensi::count());
        $this->assertTrue(Nilai::exists());
    }

    public function test_nilai_contoh_menghasilkan_ipk(): void
    {
        $this->seed();

        $mahasiswa = Mahasiswa::where('nim', '2023TI001')->firstOrFail();
        $penilaian = app(PenilaianService::class);

        $this->assertSame(3.5, $penilaian->ipk($mahasiswa));
        $this->assertSame(6, $penilaian->sksLulus($mahasiswa));
        $this->assertSame('Sangat Memuaskan', $penilaian->predikat($penilaian->ipk($mahasiswa)));
    }

    public function test_akun_demo_dapat_membuka_halaman_siakad_sesuai_peran(): void
    {
        $this->seed();

        $this->actingAs(User::where('email', 'mahasiswa@kampus.test')->firstOrFail())
            ->get(route('krs.index'))
            ->assertOk()
            ->assertSee('Kartu Rencana Studi');

        $this->actingAs(User::where('email', 'mahasiswa@kampus.test')->firstOrFail())
            ->get(route('khs.index'))
            ->assertOk()
            ->assertSee('Kartu Hasil Studi');

        $this->actingAs(User::where('email', 'dosen@kampus.test')->firstOrFail())
            ->get(route('kelas.index'))
            ->assertOk();

        $this->actingAs(User::where('email', 'operator.prodi@kampus.test')->firstOrFail())
            ->get(route('kelas.index'))
            ->assertOk();
    }
}
