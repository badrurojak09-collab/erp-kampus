<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Jabatan;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\RiwayatJabatan;
use App\Models\Skripsi;
use App\Models\SkripsiBimbingan;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\LaporanPengajarService;
use App\Support\MenuNavigasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenSpout\Reader\CSV\Options as CsvReaderOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\MembuatDataSdm;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch18PengajarBagianBTest extends TestCase
{
    use MembuatDataSdm;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodiTi;

    private Prodi $prodiSi;

    private TahunAkademik $taAktif;

    private TahunAkademik $taLama;

    private Dosen $dosenA;

    private Dosen $dosenB;

    private Dosen $dosenC;

    private Dosen $dosenD;

    private User $superAdmin;

    private User $adminAkademik;

    private User $adminSdm;

    private User $operatorTi;

    private User $akunDosenA;

    private User $akunDosenB;

    private User $akunMahasiswa;

    private Skripsi $skripsi1;

    private Skripsi $skripsi2;

    private Skripsi $skripsi3;

    protected function setUp(): void
    {
        parent::setUp();

        PengaturanSistem::aktif()->update([
            'nama_institusi' => 'STMIK Nusantara Uji',
        ]);

        $this->prodiTi = $this->buatProdi('TI');
        $this->prodiSi = $this->buatProdi('SI');

        $this->taAktif = $this->buatTahunAkademik(true);
        $this->taLama = $this->buatTahunAkademik(false);

        $this->dosenA = $this->buatDosen($this->prodiTi, '0501018501');
        $this->dosenA->update(['nama' => 'Dr. Andi Wijaya', 'jabatan_akademik' => 'Lektor Kepala']);

        $this->dosenB = $this->buatDosen($this->prodiSi, '0502028602');
        $this->dosenB->update(['nama' => 'Siti Rahma, M.Kom.', 'jabatan_akademik' => 'Asisten Ahli']);

        $this->dosenC = $this->buatDosen($this->prodiTi, '0503038703');
        $this->dosenC->update(['nama' => 'Bambang Susilo, M.T.', 'jabatan_akademik' => 'Lektor']);

        $this->dosenD = $this->buatDosen($this->prodiSi, '0504048804');
        $this->dosenD->update(['nama' => 'Dewi Lestari, M.Kom.', 'jabatan_akademik' => 'Asisten Ahli']);

        $this->superAdmin = $this->pengguna('super_admin');
        $this->adminAkademik = $this->pengguna('admin_akademik');
        $this->adminSdm = $this->pengguna('admin_sdm');
        $this->operatorTi = $this->pengguna('operator_prodi');
        $this->operatorTi->update(['prodi_id' => $this->prodiTi->id]);

        $this->akunDosenA = $this->akunUntukDosen($this->dosenA);
        $this->akunDosenB = $this->akunUntukDosen($this->dosenB);

        $mhs1 = $this->buatMahasiswa($this->prodiTi, ['nama' => 'Budi Santoso']);
        $mhs2 = $this->buatMahasiswa($this->prodiTi, ['nama' => 'Citra Dewi']);
        $mhs3 = $this->buatMahasiswa($this->prodiSi, ['nama' => 'Deni Pratama']);
        $this->akunMahasiswa = $this->akunUntukMahasiswa($mhs1);

        // Data pengajaran singkat untuk memastikan bagian default tetap berfungsi.
        $mkTi = $this->buatMataKuliah($this->prodiTi, ['kode' => 'TI101', 'nama' => 'Algoritma Pemrograman', 'sks' => 3]);
        $this->buatKelas($mkTi, $this->taAktif, $this->dosenA, ['kode_kelas' => 'A']);

        $this->skripsi1 = Skripsi::create([
            'mahasiswa_id' => $mhs1->id,
            'tahun_akademik_id' => $this->taAktif->id,
            'judul' => 'Sistem Parkir Cerdas Berbasis IoT',
            'dosen_pembimbing1_id' => $this->dosenA->id,
            'dosen_pembimbing2_id' => $this->dosenB->id,
            'dosen_penguji1_id' => $this->dosenC->id,
            'dosen_penguji2_id' => $this->dosenD->id,
            'dosen_penguji3_id' => $this->dosenB->id,
            'status' => 'bimbingan',
            'tanggal_pengajuan' => '2026-09-01',
        ]);

        $this->skripsi2 = Skripsi::create([
            'mahasiswa_id' => $mhs2->id,
            'tahun_akademik_id' => $this->taAktif->id,
            'judul' => 'Analisis Keamanan Jaringan Kampus',
            'dosen_pembimbing1_id' => $this->dosenB->id,
            'dosen_pembimbing2_id' => $this->dosenC->id,
            'dosen_penguji1_id' => $this->dosenA->id,
            'dosen_penguji2_id' => $this->dosenD->id,
            'dosen_penguji3_id' => $this->dosenC->id,
            'status' => 'selesai',
            'tanggal_sidang' => '2026-12-10',
            'nilai_akhir' => 88.50,
            'nilai_huruf' => 'A',
        ]);

        $this->skripsi3 = Skripsi::create([
            'mahasiswa_id' => $mhs3->id,
            'tahun_akademik_id' => $this->taLama->id,
            'judul' => 'Sistem Informasi Inventaris Sekolah',
            'dosen_pembimbing1_id' => $this->dosenA->id,
            'dosen_pembimbing2_id' => $this->dosenD->id,
            'dosen_penguji1_id' => $this->dosenC->id,
            'dosen_penguji2_id' => $this->dosenB->id,
            'dosen_penguji3_id' => $this->dosenD->id,
            'status' => 'selesai',
            'tanggal_sidang' => '2026-06-15',
            'nilai_akhir' => 80.00,
            'nilai_huruf' => 'AB',
        ]);

        // Sesi bimbingan: disetujui dihitung, menunggu/revisi tidak dihitung.
        foreach ([
            [$this->skripsi1, $this->dosenA, '2026-11-01', 'disetujui'],
            [$this->skripsi1, $this->dosenA, '2026-11-08', 'disetujui'],
            [$this->skripsi1, $this->dosenA, '2026-11-15', 'menunggu'],
            [$this->skripsi1, $this->dosenB, '2026-11-02', 'disetujui'],
            [$this->skripsi1, $this->dosenB, '2026-11-09', 'revisi'],
            [$this->skripsi2, $this->dosenB, '2026-11-20', 'disetujui'],
            [$this->skripsi2, $this->dosenB, '2026-11-27', 'disetujui'],
            [$this->skripsi3, $this->dosenA, '2026-05-10', 'disetujui'],
        ] as [$skripsi, $dosen, $tanggal, $status]) {
            SkripsiBimbingan::create([
                'skripsi_id' => $skripsi->id,
                'dosen_id' => $dosen->id,
                'tanggal' => $tanggal,
                'bab_topik' => 'Bab '.$tanggal,
                'status' => $status,
            ]);
        }

        // Tugas tambahan: dosenA memiliki pegawai dan riwayat jabatan.
        $unitTi = UnitKerja::create([
            'kode' => 'UNIT-TI',
            'nama' => 'Bagian Akademik TI',
            'jenis' => 'prodi',
            'prodi_id' => $this->prodiTi->id,
            'fakultas_id' => $this->prodiTi->fakultas_id,
        ]);
        $jabatanKetua = Jabatan::firstOrCreate(['nama' => 'Ketua Program Studi'], ['keterangan' => 'Struktural']);
        $jabatanSekretaris = Jabatan::firstOrCreate(['nama' => 'Sekretaris Program Studi'], ['keterangan' => 'Struktural']);
        $jabatanLab = Jabatan::firstOrCreate(['nama' => 'Kepala Laboratorium'], ['keterangan' => 'Struktural']);

        $pegawaiA = $this->buatPegawai($this->prodiTi, [
            'nama' => 'Dr. Andi Wijaya',
            'unit_kerja_id' => $unitTi->id,
            'jabatan_id' => $jabatanKetua->id,
        ]);
        $this->dosenA->update(['pegawai_id' => $pegawaiA->id]);

        RiwayatJabatan::create([
            'pegawai_id' => $pegawaiA->id,
            'jabatan_id' => $jabatanKetua->id,
            'unit_kerja_id' => $unitTi->id,
            'tanggal_mulai' => '2024-01-01',
            'tanggal_selesai' => null,
        ]);
        RiwayatJabatan::create([
            'pegawai_id' => $pegawaiA->id,
            'jabatan_id' => $jabatanSekretaris->id,
            'unit_kerja_id' => $unitTi->id,
            'tanggal_mulai' => '2020-01-01',
            'tanggal_selesai' => '2023-12-31',
        ]);
        RiwayatJabatan::create([
            'pegawai_id' => $pegawaiA->id,
            'jabatan_id' => $jabatanLab->id,
            'unit_kerja_id' => $unitTi->id,
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonth()->toDateString(),
        ]);

        $unitSi = UnitKerja::create([
            'kode' => 'UNIT-SI',
            'nama' => 'Bagian Umum SI',
            'jenis' => 'prodi',
            'prodi_id' => $this->prodiSi->id,
            'fakultas_id' => $this->prodiSi->fakultas_id,
        ]);
        $pegawaiB = $this->buatPegawai($this->prodiSi, [
            'nama' => 'Siti Rahma, M.Kom.',
            'unit_kerja_id' => $unitSi->id,
        ]);
        $this->dosenB->update(['pegawai_id' => $pegawaiB->id]);
    }

    public function test_akses_per_peran_dan_tab_bagian(): void
    {
        foreach (['laporan-pengajar.index', 'laporan-pengajar.saya', 'laporan-pengajar.ekspor.xlsx', 'laporan-pengajar.ekspor.csv', 'laporan-pengajar.pdf'] as $namaRute) {
            $this->get(route($namaRute))->assertRedirect(route('login'));
        }

        foreach ([$this->superAdmin, $this->adminAkademik, $this->adminSdm, $this->operatorTi] as $pengguna) {
            $this->actingAs($pengguna)->get(route('laporan-pengajar.index'))->assertOk();
            $this->actingAs($pengguna)->get(route('laporan-pengajar.index', ['bagian' => 'bimbingan']))->assertOk();
            $this->actingAs($pengguna)->get(route('laporan-pengajar.ekspor.xlsx', ['bagian' => 'penguji']))->assertOk();
            $this->actingAs($pengguna)->get(route('laporan-pengajar.ekspor.csv', ['bagian' => 'tugas']))->assertOk();
            $this->actingAs($pengguna)->get(route('laporan-pengajar.pdf', ['bagian' => 'bimbingan']))->assertOk();
            $this->actingAs($pengguna)->get(route('laporan-pengajar.saya'))->assertForbidden();

            $labels = $this->kumpulkanLabelMenu($pengguna);
            $this->assertContains('Laporan Pengajaran', $labels);
            $this->assertNotContains('Laporan Pengajaran Saya', $labels);
        }

        $this->actingAs($this->akunDosenA)
            ->get(route('laporan-pengajar.saya', ['bagian' => 'penguji']))
            ->assertOk()
            ->assertSee('Pengajaran')
            ->assertSee('Bimbingan')
            ->assertSee('Penguji')
            ->assertSee('Tugas Tambahan');
        $this->actingAs($this->akunDosenA)->get(route('laporan-pengajar.index'))->assertForbidden();

        $labelsDosen = $this->kumpulkanLabelMenu($this->akunDosenA);
        $this->assertContains('Laporan Pengajaran Saya', $labelsDosen);
        $this->assertNotContains('Laporan Pengajaran', $labelsDosen);

        foreach ([$this->akunMahasiswa, $this->pengguna('admin_keuangan'), $this->pengguna('pustakawan'), $this->pengguna('admin_umum')] as $terlarang) {
            $this->actingAs($terlarang)->get(route('laporan-pengajar.index'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('laporan-pengajar.saya'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('laporan-pengajar.ekspor.xlsx'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('laporan-pengajar.ekspor.csv'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('laporan-pengajar.pdf'))->assertForbidden();
        }
    }

    public function test_tab_bagian_dan_default_pengajaran(): void
    {
        $this->actingAs($this->adminAkademik)
            ->get(route('laporan-pengajar.index', ['bagian' => 'bimbingan']))
            ->assertOk()
            ->assertViewHas('bagian', 'bimbingan')
            ->assertSee('Bimbingan Aktif')
            ->assertSee('Sistem Parkir Cerdas Berbasis IoT');

        foreach (['pengajaran', 'bimbingan', 'penguji', 'tugas'] as $bagian) {
            $this->actingAs($this->adminAkademik)
                ->get(route('laporan-pengajar.index', ['bagian' => $bagian]))
                ->assertOk()
                ->assertViewHas('bagian', $bagian);
        }

        // Nilai bagian tidak dikenal kembali ke pengajaran.
        $this->actingAs($this->adminAkademik)
            ->get(route('laporan-pengajar.index', ['bagian' => 'tidak-ada']))
            ->assertOk()
            ->assertViewHas('bagian', 'pengajaran')
            ->assertSee('Algoritma Pemrograman');

        $this->actingAs($this->akunDosenA)
            ->get(route('laporan-pengajar.saya', ['bagian' => 'tugas']))
            ->assertOk()
            ->assertViewHas('bagian', 'tugas')
            ->assertSee('Ketua Program Studi');
    }

    public function test_bagian_bimbingan_menghitung_aktif_selesai_dan_sesi_disetujui(): void
    {
        $service = app(LaporanPengajarService::class);
        $filter = $service->normalisasiFilter(['bagian' => 'bimbingan'], $this->adminAkademik);
        $hasil = $service->susunLaporan($filter);

        $this->assertSame('bimbingan', $filter['bagian']);
        $this->assertSame(3, $hasil['dosen']->count()); // A, B, C pada TA aktif
        $this->assertSame(2, $hasil['ringkasan']['total_aktif']);
        $this->assertSame(2, $hasil['ringkasan']['total_selesai']);
        $this->assertSame(5, $hasil['ringkasan']['total_sesi']);

        $grupA = $hasil['dosen']->firstWhere(fn ($grup) => $grup['dosen']->id === $this->dosenA->id);
        $this->assertSame(1, $grupA['ringkasan']['total_aktif']);
        $this->assertSame(0, $grupA['ringkasan']['total_selesai']);
        $this->assertSame(2, $grupA['ringkasan']['sesi_disetujui']);
        $this->assertSame('Pembimbing 1', $grupA['baris']->first()['peran']);
        $this->assertSame('Budi Santoso', $grupA['baris']->first()['nama']);
        $this->assertSame('Sistem Parkir Cerdas Berbasis IoT', $grupA['baris']->first()['judul']);
        $this->assertSame('Bimbingan', $grupA['baris']->first()['status_label']);

        $grupB = $hasil['dosen']->firstWhere(fn ($grup) => $grup['dosen']->id === $this->dosenB->id);
        $this->assertSame(1, $grupB['ringkasan']['total_aktif']);
        $this->assertSame(1, $grupB['ringkasan']['total_selesai']);
        $this->assertSame(3, $grupB['ringkasan']['sesi_disetujui']);
        $peranB = $grupB['baris']->pluck('peran')->sort()->values()->all();
        $this->assertSame(['Pembimbing 1', 'Pembimbing 2'], $peranB);

        // Filter TA lama.
        $lama = $service->susunLaporan($service->normalisasiFilter([
            'bagian' => 'bimbingan',
            'tahun_akademik_id' => $this->taLama->id,
        ], $this->adminAkademik));
        $this->assertSame(2, $lama['dosen']->count()); // A dan D
        $grupALama = $lama['dosen']->firstWhere(fn ($grup) => $grup['dosen']->id === $this->dosenA->id);
        $this->assertSame(1, $grupALama['ringkasan']['total_selesai']);
        $this->assertSame(1, $grupALama['ringkasan']['sesi_disetujui']);

        // Filter prodi SI.
        $si = $service->susunLaporan($service->normalisasiFilter([
            'bagian' => 'bimbingan',
            'prodi_id' => $this->prodiSi->id,
        ], $this->adminAkademik));
        $this->assertSame(1, $si['dosen']->count());
        $this->assertSame($this->dosenB->id, $si['dosen']->first()['dosen']->id);

        // Filter dosen dan cari.
        $perDosen = $service->susunLaporan($service->normalisasiFilter([
            'bagian' => 'bimbingan',
            'dosen_id' => $this->dosenC->id,
        ], $this->adminAkademik));
        $this->assertSame(1, $perDosen['dosen']->count());
        $this->assertSame(1, $perDosen['dosen']->first()['ringkasan']['total_selesai']);

        $cari = $service->susunLaporan($service->normalisasiFilter([
            'bagian' => 'bimbingan',
            'cari' => 'Rahma',
        ], $this->adminAkademik));
        $this->assertSame(1, $cari['dosen']->count());
        $this->assertSame($this->dosenB->id, $cari['dosen']->first()['dosen']->id);

        // Operator prodi TI tidak bisa melihat dosen SI.
        $this->actingAs($this->operatorTi)
            ->get(route('laporan-pengajar.index', ['bagian' => 'bimbingan', 'prodi_id' => $this->prodiSi->id]))
            ->assertOk()
            ->assertSee('Dr. Andi Wijaya')
            ->assertSee('Bambang Susilo, M.T.')
            ->assertDontSee('Siti Rahma, M.Kom.');

        $this->actingAs($this->operatorTi)
            ->get(route('laporan-pengajar.index', ['bagian' => 'bimbingan', 'dosen_id' => $this->dosenB->id]))
            ->assertOk()
            ->assertSee('Belum ada data bimbingan sesuai filter yang dipilih.');

        // Halaman dosen sendiri hanya memuat miliknya.
        $this->actingAs($this->akunDosenA)
            ->get(route('laporan-pengajar.saya', ['bagian' => 'bimbingan']))
            ->assertOk()
            ->assertSee('Sistem Parkir Cerdas Berbasis IoT')
            ->assertDontSee('Analisis Keamanan Jaringan Kampus')
            ->assertViewHas('baris', fn ($baris) => $baris->count() === 1);
    }

    public function test_bagian_penguji_sidang_peran_tanggal_dan_nilai(): void
    {
        $service = app(LaporanPengajarService::class);
        $filter = $service->normalisasiFilter(['bagian' => 'penguji'], $this->adminAkademik);
        $hasil = $service->susunLaporan($filter);

        $this->assertSame(4, $hasil['dosen']->count());
        $this->assertSame(3, $hasil['ringkasan']['total_sidang']);
        $this->assertSame(6, $hasil['ringkasan']['total_ditugaskan']);

        $grupA = $hasil['dosen']->firstWhere(fn ($grup) => $grup['dosen']->id === $this->dosenA->id);
        $this->assertSame(1, $grupA['ringkasan']['total_sidang']);
        $this->assertSame(1, $grupA['ringkasan']['total_ditugaskan']);
        $barisA = $grupA['baris']->first();
        $this->assertSame('Penguji 1', $barisA['peran']);
        $this->assertSame('Citra Dewi', $barisA['nama']);
        $this->assertSame('10/12/2026', $barisA['tanggal_sidang']);
        $this->assertSame(88.5, $barisA['nilai_akhir']);
        $this->assertSame('A', $barisA['nilai_huruf']);

        $grupB = $hasil['dosen']->firstWhere(fn ($grup) => $grup['dosen']->id === $this->dosenB->id);
        $this->assertSame(0, $grupB['ringkasan']['total_sidang']);
        $this->assertSame(1, $grupB['ringkasan']['total_ditugaskan']);
        $this->assertSame('Penguji 3', $grupB['baris']->first()['peran']);

        $grupD = $hasil['dosen']->firstWhere(fn ($grup) => $grup['dosen']->id === $this->dosenD->id);
        $this->assertSame(1, $grupD['ringkasan']['total_sidang']);
        $this->assertSame(2, $grupD['ringkasan']['total_ditugaskan']);
        $this->assertSame(['Penguji 2'], $grupD['baris']->pluck('peran')->unique()->values()->all());

        // Filter prodi SI (B dan D).
        $si = $service->susunLaporan($service->normalisasiFilter([
            'bagian' => 'penguji',
            'prodi_id' => $this->prodiSi->id,
        ], $this->adminAkademik));
        $this->assertSame(2, $si['dosen']->count());
        $this->assertSame(1, $si['ringkasan']['total_sidang']);
        $this->assertSame(3, $si['ringkasan']['total_ditugaskan']);

        // Filter TA lama: Skripsi3 diuji C, B, D.
        $lama = $service->susunLaporan($service->normalisasiFilter([
            'bagian' => 'penguji',
            'tahun_akademik_id' => $this->taLama->id,
        ], $this->adminAkademik));
        $this->assertSame(3, $lama['dosen']->count());
        $this->assertSame(3, $lama['ringkasan']['total_sidang']);
        $this->assertSame('15/06/2026', $lama['dosen']->firstWhere(fn ($grup) => $grup['dosen']->id === $this->dosenC->id)['baris']->first()['tanggal_sidang']);

        $this->actingAs($this->adminAkademik)
            ->get(route('laporan-pengajar.index', ['bagian' => 'penguji']))
            ->assertOk()
            ->assertSee('Sidang Diuji')
            ->assertSee('10/12/2026')
            ->assertSee('88,50');

        $this->actingAs($this->akunDosenA)
            ->get(route('laporan-pengajar.saya', ['bagian' => 'penguji']))
            ->assertOk()
            ->assertSee('Analisis Keamanan Jaringan Kampus')
            ->assertDontSee('Sistem Parkir Cerdas Berbasis IoT')
            ->assertViewHas('ringkasan', fn ($ringkasan) => $ringkasan['total_sidang'] === 1);
    }

    public function test_bagian_tugas_tambahan_jabatan_riwayat_dan_unit_kerja(): void
    {
        $service = app(LaporanPengajarService::class);
        $filter = $service->normalisasiFilter(['bagian' => 'tugas'], $this->adminAkademik);
        $hasil = $service->susunLaporan($filter);

        $this->assertSame(4, $hasil['dosen']->count());
        $this->assertSame(2, $hasil['ringkasan']['total_struktural_aktif']);
        $this->assertSame(3, $hasil['ringkasan']['total_riwayat']);

        $grupA = $hasil['dosen']->firstWhere(fn ($grup) => $grup['dosen']->id === $this->dosenA->id);
        $this->assertSame('Bagian Akademik TI', $grupA['unit_kerja']);
        $this->assertSame('Lektor Kepala', $grupA['dosen']->jabatan_akademik);
        $this->assertSame(2, $grupA['ringkasan']['jumlah_struktural_aktif']);
        $this->assertSame(3, $grupA['ringkasan']['jumlah_riwayat']);
        $this->assertStringContainsString('Ketua Program Studi', $grupA['ringkasan']['struktural_aktif']);
        $this->assertStringContainsString('Kepala Laboratorium', $grupA['ringkasan']['struktural_aktif']);
        $this->assertStringNotContainsString('Sekretaris Program Studi', $grupA['ringkasan']['struktural_aktif']);
        $statusBaris = $grupA['baris']->pluck('status_label', 'jabatan')->all();
        $this->assertSame('Aktif', $statusBaris['Ketua Program Studi']);
        $this->assertSame('Selesai', $statusBaris['Sekretaris Program Studi']);
        $this->assertSame('Aktif', $statusBaris['Kepala Laboratorium']);

        $grupB = $hasil['dosen']->firstWhere(fn ($grup) => $grup['dosen']->id === $this->dosenB->id);
        $this->assertSame('Bagian Umum SI', $grupB['unit_kerja']);
        $this->assertSame(0, $grupB['ringkasan']['jumlah_struktural_aktif']);
        $this->assertTrue($grupB['baris']->isEmpty());

        $grupC = $hasil['dosen']->firstWhere(fn ($grup) => $grup['dosen']->id === $this->dosenC->id);
        $this->assertSame('-', $grupC['unit_kerja']);
        $this->assertSame(0, $grupC['ringkasan']['jumlah_riwayat']);

        $prodiTi = $service->susunLaporan($service->normalisasiFilter([
            'bagian' => 'tugas',
            'prodi_id' => $this->prodiTi->id,
        ], $this->adminAkademik));
        $this->assertSame(2, $prodiTi['dosen']->count());

        $cari = $service->susunLaporan($service->normalisasiFilter([
            'bagian' => 'tugas',
            'cari' => 'Bambang',
        ], $this->adminAkademik));
        $this->assertSame(1, $cari['dosen']->count());
        $this->assertSame($this->dosenC->id, $cari['dosen']->first()['dosen']->id);

        $this->actingAs($this->adminSdm)
            ->get(route('laporan-pengajar.index', ['bagian' => 'tugas']))
            ->assertOk()
            ->assertSee('Jabatan Struktural Aktif')
            ->assertSee('Bagian Akademik TI')
            ->assertSee('Sekretaris Program Studi')
            ->assertSee('Lektor Kepala');

        $this->actingAs($this->akunDosenA)
            ->get(route('laporan-pengajar.saya', ['bagian' => 'tugas']))
            ->assertOk()
            ->assertSee('Ketua Program Studi')
            ->assertSee('Kepala Laboratorium')
            ->assertViewHas('ringkasan', fn ($ringkasan) => $ringkasan['jumlah_struktural_aktif'] === 2);
    }

    public function test_ekspor_semua_bagian_xlsx_csv_pdf_dan_nama_berkas(): void
    {
        $service = app(LaporanPengajarService::class);
        $awalan = [
            'pengajaran' => 'laporan-pengajaran-dosen',
            'bimbingan' => 'laporan-bimbingan-dosen',
            'penguji' => 'laporan-penguji-dosen',
            'tugas' => 'laporan-tugas-tambahan-dosen',
        ];
        $teksPdf = [
            'pengajaran' => 'Algoritma Pemrograman',
            'bimbingan' => 'Bimbingan Aktif',
            'penguji' => 'Sidang Diuji',
            'tugas' => 'Jabatan Struktural Aktif',
        ];

        foreach ($awalan as $bagian => $prefix) {
            $query = ['bagian' => $bagian, 'tahun_akademik_id' => $this->taAktif->id];

            $resXlsx = $this->actingAs($this->adminAkademik)->get(route('laporan-pengajar.ekspor.xlsx', $query));
            $resXlsx->assertOk();
            $this->assertStringContainsString($prefix, (string) $resXlsx->headers->get('Content-Disposition'));
            $this->assertStringContainsString('.xlsx', (string) $resXlsx->headers->get('Content-Disposition'));
            $barisXlsx = $this->bacaXlsx($resXlsx->baseResponse);
            $this->assertSame('NIDN', $barisXlsx[0][0]);
            $this->assertGreaterThan(1, count($barisXlsx));

            $resCsv = $this->actingAs($this->adminAkademik)->get(route('laporan-pengajar.ekspor.csv', $query));
            $resCsv->assertOk();
            $this->assertStringContainsString($prefix, (string) $resCsv->headers->get('Content-Disposition'));
            $this->assertStringContainsString('.csv', (string) $resCsv->headers->get('Content-Disposition'));
            $this->assertStringStartsWith("\xEF\xBB\xBF", (string) file_get_contents($resCsv->baseResponse->getFile()->getPathname()));
            $barisCsv = $this->bacaCsv($resCsv->baseResponse);
            $this->assertSame('NIDN', $barisCsv[0][0]);
            $this->assertGreaterThan(1, count($barisCsv));

            $resPdf = $this->actingAs($this->adminAkademik)->get(route('laporan-pengajar.pdf', $query));
            $resPdf->assertOk();
            $this->assertStringContainsString($prefix, (string) $resPdf->headers->get('Content-Disposition'));
            $this->assertStringContainsString('.pdf', (string) $resPdf->headers->get('Content-Disposition'));
            $this->assertStringStartsWith('%PDF-', (string) $resPdf->getContent());

            $filter = $service->normalisasiFilter($query, $this->adminAkademik);
            $hasil = $service->susunLaporan($filter);
            $html = view('laporan-pengajar.pdf', [
                'judul' => $service->judulLaporan($bagian),
                'keterangan' => $service->teksFilter($filter),
                'modeSaya' => false,
                'bagian' => $bagian,
                'grupDosen' => $hasil['dosen'],
                'ringkasan' => $hasil['ringkasan'],
            ])->render();
            $this->assertStringContainsString('STMIK Nusantara Uji', $html);
            $this->assertStringContainsString($teksPdf[$bagian], $html);
        }

        // Ekspor mode saya untuk dosen memakai nama berkas bagian + saya.
        $resDosen = $this->actingAs($this->akunDosenA)->get(route('laporan-pengajar.ekspor.csv', ['bagian' => 'bimbingan']));
        $resDosen->assertOk();
        $this->assertStringContainsString('laporan-bimbingan-saya', (string) $resDosen->headers->get('Content-Disposition'));
    }

    /**
     * @return array<int, string>
     */
    private function kumpulkanLabelMenu(User $pengguna): array
    {
        return collect(MenuNavigasi::untuk($pengguna))
            ->flatMap(fn (array $grup) => collect($grup['items'])->pluck('label'))
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function bacaXlsx(BinaryFileResponse $response): array
    {
        $reader = new XlsxReader;
        $reader->open($response->getFile()->getPathname());

        $hasil = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $hasil[] = $row->toArray();
            }
            break;
        }
        $reader->close();

        return $hasil;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function bacaCsv(BinaryFileResponse $response): array
    {
        $options = new CsvReaderOptions;
        $options->FIELD_DELIMITER = ';';
        $reader = new CsvReader($options);
        $reader->open($response->getFile()->getPathname());

        $hasil = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $hasil[] = $row->toArray();
            }
            break;
        }
        $reader->close();

        return $hasil;
    }
}
