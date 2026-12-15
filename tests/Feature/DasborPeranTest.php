<?php

namespace Tests\Feature;

use App\Models\GelombangPmb;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class DasborPeranTest extends TestCase
{
    use MembuatDataKeuangan;
    use MembuatDataSiakad;
    use RefreshDatabase;

    public function test_dasbor_mahasiswa_menampilkan_jadwal_krs_dan_tagihan(): void
    {
        $prodi = $this->buatProdi('TI');
        $tahun = $this->buatTahunAkademik();
        $mahasiswa = $this->buatMahasiswa($prodi, ['nama' => 'Andi Mahasiswa']);
        $dosen = $this->buatDosen($prodi);
        $mk = $this->buatMataKuliah($prodi, ['nama' => 'Algoritma Dasar']);
        $hariIni = strtolower(Carbon::now()->locale('id')->dayName);
        $kelas = $this->buatKelas($mk, $tahun, $dosen, ['hari' => $hariIni, 'jam_mulai' => '08:00', 'jam_selesai' => '10:00']);
        $this->krsDisetujui($mahasiswa, $tahun, [$kelas]);

        $jenis = $this->buatJenisTagihan('SPP');
        $this->buatTagihan($mahasiswa, $tahun, $jenis, 750000);

        $akun = $this->akunUntukMahasiswa($mahasiswa);

        $this->actingAs($akun)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Jadwal Hari Ini')
            ->assertSee('Algoritma Dasar')
            ->assertSee('Status KRS')
            ->assertSee('Disetujui')
            ->assertSee('Tagihan Belum Lunas')
            ->assertSee('750.000')
            ->assertSee('Mahasiswa Aktif');
    }

    public function test_dasbor_dosen_menampilkan_kelas_honor_dan_jadwal(): void
    {
        $prodi = $this->buatProdi('TI');
        $tahun = $this->buatTahunAkademik();
        $dosen = $this->buatDosen($prodi, '0512038509');
        $mk = $this->buatMataKuliah($prodi, ['nama' => 'Basis Data']);
        $hariIni = strtolower(Carbon::now()->locale('id')->dayName);
        $this->buatKelas($mk, $tahun, $dosen, ['hari' => $hariIni]);

        $akun = $this->akunUntukDosen($dosen);

        $this->actingAs($akun)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Kelas Diampu')
            ->assertSee('Basis Data')
            ->assertSee('Honor Mengajar')
            ->assertSee('Jadwal Hari Ini');
    }

    public function test_dasbor_admin_keuangan_menampilkan_tunggakan_dan_pembayaran_terbaru(): void
    {
        $prodi = $this->buatProdi('TI');
        $tahun = $this->buatTahunAkademik();
        $mahasiswa = $this->buatMahasiswa($prodi, ['nama' => 'Citra Tunggakan']);
        $jenis = $this->buatJenisTagihan('SPP');
        $this->buatTagihan($mahasiswa, $tahun, $jenis, 1200000);

        $this->actingAs($this->adminKeuangan())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Keuangan')
            ->assertSee('Tunggakan')
            ->assertSee('1.200.000')
            ->assertSee('Pembayaran Terbaru');
    }

    public function test_dasbor_admin_sdm_menampilkan_presensi_dan_cuti_menunggu(): void
    {
        $this->actingAs($this->pengguna('admin_sdm'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan SDM')
            ->assertSee('Presensi Hari Ini')
            ->assertSee('Cuti Menunggu Persetujuan');
    }

    public function test_dasbor_admin_pmb_menampilkan_jumlah_pendaftar_per_gelombang(): void
    {
        GelombangPmb::create([
            'nama' => 'Gelombang Uji 2026',
            'tahun' => 2026,
            'tanggal_buka' => now()->subDays(5)->toDateString(),
            'tanggal_tutup' => now()->addDays(5)->toDateString(),
            'kuota' => 100,
            'daya_tampung' => 80,
            'is_aktif' => true,
        ]);

        $this->actingAs($this->pengguna('admin_pmb'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan PMB')
            ->assertSee('Gelombang Uji 2026')
            ->assertSee('pendaftar dari kuota 100');
    }
}
