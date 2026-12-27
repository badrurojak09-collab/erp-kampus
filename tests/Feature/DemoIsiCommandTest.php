<?php

namespace Tests\Feature;

use App\Models\Mahasiswa;
use App\Models\PendaftaranPmb;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Models\WisudaPeserta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
        $this->assertGreaterThanOrEqual(100, Mahasiswa::where('status', 'lulus')->count());
        $this->assertGreaterThanOrEqual(100, WisudaPeserta::count());
        $this->assertSame(10, TahunAkademik::count());

        // Nama mahasiswa hampir semua unik.
        $total = Mahasiswa::count();
        $unik = Mahasiswa::distinct('nama')->count('nama');
        $this->assertGreaterThanOrEqual((int) ($total * 0.95), $unik);

        // Modul LMS terisi.
        $this->assertGreaterThan(0, DB::table('materi_ajar')->count());
        $this->assertGreaterThan(0, DB::table('tugas')->count());
        $this->assertGreaterThan(0, DB::table('kuis')->count());
        $this->assertGreaterThan(0, DB::table('forum_topik')->count());
        $this->assertGreaterThan(0, DB::table('presensi_sesi')->count());
    }

    public function test_hash_akun_demo_terverifikasi(): void
    {
        $this->artisan('demo:isi', ['--fresh' => true])
            ->assertExitCode(0);

        $admin = User::where('email', 'superadmin@kampus.test')->firstOrFail();
        $this->assertTrue(Hash::check('Kampus123!', $admin->password));

        $mahasiswaUser = User::where('email', 'like', '%@student.kampus.test')->firstOrFail();
        $mahasiswa = Mahasiswa::where('user_id', $mahasiswaUser->id)->firstOrFail();
        $this->assertTrue(Hash::check($mahasiswa->tanggal_lahir->format('dmY'), $mahasiswaUser->password));

        $dosenUser = User::whereHas('dosen')->where('email', '!=', 'dosen@kampus.test')->first();
        if ($dosenUser !== null) {
            $dosen = $dosenUser->dosen;
            $this->assertTrue(Hash::check($dosen->tanggal_lahir->format('dmY'), $dosenUser->password));
        }
    }

    public function test_demo_isi_tanpa_fresh_ditolak_jika_database_sudah_ada_data(): void
    {
        $this->artisan('demo:isi', ['--fresh' => true])
            ->assertExitCode(0);

        $this->artisan('demo:isi')
            ->assertExitCode(1);
    }

    public function test_demo_isi_hanya_lms(): void
    {
        $this->artisan('demo:isi', ['--fresh' => true, '--hanya' => 'master,akademik,lms'])
            ->assertExitCode(0);

        $this->assertGreaterThan(0, DB::table('materi_ajar')->count());
    }
}
