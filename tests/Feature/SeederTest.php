<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_mengisi_data_contoh_sesuai_jumlah(): void
    {
        $this->seed();

        $this->assertSame(2, Fakultas::count());
        $this->assertSame(4, Prodi::count());
        $this->assertSame(10, TahunAkademik::count());
        $this->assertSame(8, Dosen::count());
        // 20 mahasiswa contoh SIAKAD + 1 mahasiswa hasil daftar ulang PMB.
        $this->assertSame(21, Mahasiswa::count());
        $this->assertSame(20, MataKuliah::count());
        $this->assertSame(1, TahunAkademik::aktif()->count());
    }

    public function test_seeder_membuat_satu_pengguna_untuk_setiap_peran(): void
    {
        $this->seed();

        foreach (['super_admin', 'admin_akademik', 'operator_prodi'] as $peran) {
            $this->assertSame(1, User::role($peran)->count(), "Jumlah pengguna peran {$peran} salah.");
        }

        // Setiap dosen hasil seeder otomatis memiliki akun dengan peran dosen.
        $this->assertSame(Dosen::count(), User::role('dosen')->count(), 'Jumlah pengguna peran dosen salah.');
        $this->assertSame(0, Dosen::whereNull('user_id')->count(), 'Masih ada dosen tanpa akun.');

        // Mahasiswa contoh SIAKAD + akun mahasiswa baru dari daftar ulang PMB.
        $this->assertSame(2, User::role('mahasiswa')->count());
        $this->assertSame(1, User::role('admin_pmb')->count());
    }

    public function test_akun_dosen_dan_mahasiswa_terhubung_ke_data_induk(): void
    {
        $this->seed();

        $akunDosen = User::where('email', 'dosen@kampus.test')->firstOrFail();
        $akunMahasiswa = User::where('email', 'mahasiswa@kampus.test')->firstOrFail();

        $this->assertNotNull(Dosen::where('user_id', $akunDosen->id)->first());
        $this->assertNotNull(Mahasiswa::where('user_id', $akunMahasiswa->id)->first());
        $this->assertSame('2023TI001', Mahasiswa::where('user_id', $akunMahasiswa->id)->value('nim'));
    }
}
