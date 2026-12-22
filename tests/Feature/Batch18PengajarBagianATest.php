<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\LaporanPengajarService;
use App\Support\MenuNavigasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\CSV\Options as CsvReaderOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch18PengajarBagianATest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodiTi;

    private Prodi $prodiSi;

    private TahunAkademik $taAktif;

    private TahunAkademik $taLama;

    private Dosen $dosenA;

    private Dosen $dosenB;

    private User $superAdmin;

    private User $adminAkademik;

    private User $operatorTi;

    private User $akunDosenA;

    private User $akunDosenB;

    private User $akunMahasiswa;

    private Kelas $kelasA1;

    private Kelas $kelasA2;

    private Kelas $kelasB1;

    private Kelas $kelasALama;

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
        $this->dosenA->update(['nama' => 'Dr. Andi Wijaya', 'jabatan_akademik' => 'Lektor Kepala', 'pendidikan_terakhir' => 'S3']);

        $this->dosenB = $this->buatDosen($this->prodiSi, '0502028602');
        $this->dosenB->update(['nama' => 'Siti Rahma, M.Kom.', 'jabatan_akademik' => 'Asisten Ahli', 'pendidikan_terakhir' => 'S2']);

        $this->superAdmin = $this->pengguna('super_admin');
        $this->adminAkademik = $this->pengguna('admin_akademik');
        $this->operatorTi = $this->pengguna('operator_prodi');
        $this->operatorTi->update(['prodi_id' => $this->prodiTi->id]);

        $this->akunDosenA = $this->akunUntukDosen($this->dosenA);
        $this->akunDosenB = $this->akunUntukDosen($this->dosenB);

        $mhs1 = $this->buatMahasiswa($this->prodiTi, ['nama' => 'Budi Santoso']);
        $mhs2 = $this->buatMahasiswa($this->prodiTi, ['nama' => 'Citra Dewi']);
        $mhs3 = $this->buatMahasiswa($this->prodiSi, ['nama' => 'Deni Pratama']);
        $this->akunMahasiswa = $this->akunUntukMahasiswa($mhs1);

        $mkTi1 = $this->buatMataKuliah($this->prodiTi, ['kode' => 'TI101', 'nama' => 'Algoritma Pemrograman', 'sks' => 3]);
        $mkTi2 = $this->buatMataKuliah($this->prodiTi, ['kode' => 'TI102', 'nama' => 'Struktur Data', 'sks' => 4]);
        $mkSi1 = $this->buatMataKuliah($this->prodiSi, ['kode' => 'SI201', 'nama' => 'Sistem Informasi Manajemen', 'sks' => 3]);

        $this->kelasA1 = $this->buatKelas($mkTi1, $this->taAktif, $this->dosenA, [
            'kode_kelas' => 'A',
            'hari' => 'senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:30',
            'ruang' => 'R-101',
            'kapasitas' => 35,
            'status_nilai' => 'draft',
        ]);

        $this->kelasA2 = $this->buatKelas($mkTi2, $this->taAktif, $this->dosenA, [
            'kode_kelas' => 'B',
            'hari' => 'rabu',
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:30',
            'ruang' => 'R-102',
            'kapasitas' => 30,
            'status_nilai' => 'disahkan',
        ]);

        $this->kelasB1 = $this->buatKelas($mkSi1, $this->taAktif, $this->dosenB, [
            'kode_kelas' => 'A',
            'hari' => 'selasa',
            'jam_mulai' => '13:00',
            'jam_selesai' => '15:30',
            'ruang' => 'R-201',
            'kapasitas' => 40,
            'status_nilai' => 'diajukan',
        ]);

        $this->kelasALama = $this->buatKelas($mkTi1, $this->taLama, $this->dosenA, [
            'kode_kelas' => 'Z',
            'hari' => 'kamis',
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:30',
            'ruang' => 'R-103',
            'kapasitas' => 30,
        ]);

        // KRS disetujui: mhs1 ikut kelasA1 & kelasA2, mhs2 ikut kelasA1, mhs3 ikut kelasB1 & kelasALama.
        $this->krsDisetujui($mhs1, $this->taAktif, [$this->kelasA1, $this->kelasA2]);
        $this->krsDisetujui($mhs2, $this->taAktif, [$this->kelasA1]);
        $this->krsDisetujui($mhs3, $this->taAktif, [$this->kelasB1]);
        $this->krsDisetujui($mhs3, $this->taLama, [$this->kelasALama]);

        // KRS diajukan/draf tidak boleh ikut dihitung sebagai mahasiswa aktif kelas.
        $mhs4 = $this->buatMahasiswa($this->prodiTi, ['nama' => 'Eko Prasetyo']);
        $krsDiajukan = Krs::create([
            'mahasiswa_id' => $mhs4->id,
            'tahun_akademik_id' => $this->taAktif->id,
            'status' => 'diajukan',
        ]);
        KrsItem::create([
            'krs_id' => $krsDiajukan->id,
            'kelas_id' => $this->kelasA2->id,
            'sks' => 4,
        ]);

        // Absensi kelasA1: 2 pertemuan, 4 catatan -> 3 hadir, 1 sakit => 75.00%
        Absensi::create(['kelas_id' => $this->kelasA1->id, 'mahasiswa_id' => $mhs1->id, 'pertemuan' => 1, 'status' => 'hadir']);
        Absensi::create(['kelas_id' => $this->kelasA1->id, 'mahasiswa_id' => $mhs2->id, 'pertemuan' => 1, 'status' => 'hadir']);
        Absensi::create(['kelas_id' => $this->kelasA1->id, 'mahasiswa_id' => $mhs1->id, 'pertemuan' => 2, 'status' => 'hadir']);
        Absensi::create(['kelas_id' => $this->kelasA1->id, 'mahasiswa_id' => $mhs2->id, 'pertemuan' => 2, 'status' => 'sakit']);

        // Absensi kelasA2: 1 pertemuan, 1 catatan -> 1 alfa => 0.00% (Wait: use hadir/alfa = 1/2? Only 1 approved mhs, let's record 2 pertemuan)
        Absensi::create(['kelas_id' => $this->kelasA2->id, 'mahasiswa_id' => $mhs1->id, 'pertemuan' => 1, 'status' => 'hadir']);
        Absensi::create(['kelas_id' => $this->kelasA2->id, 'mahasiswa_id' => $mhs1->id, 'pertemuan' => 2, 'status' => 'hadir']);
        Absensi::create(['kelas_id' => $this->kelasA2->id, 'mahasiswa_id' => $mhs1->id, 'pertemuan' => 3, 'status' => 'alfa']);
        Absensi::create(['kelas_id' => $this->kelasA2->id, 'mahasiswa_id' => $mhs1->id, 'pertemuan' => 4, 'status' => 'izin']);
        // kelasA2: 4 pertemuan, 2 hadir dari 4 => 50.00%
        // rata-rata kehadiran dosenA (TA aktif) = (75 + 50) / 2 = 62.50%
        // kelasB1 belum punya absensi => null
    }

    public function test_akses_per_role_dan_menu_navigasi(): void
    {
        // Tamu dialihkan ke login.
        foreach (['laporan-pengajar.index', 'laporan-pengajar.saya', 'laporan-pengajar.ekspor.xlsx', 'laporan-pengajar.ekspor.csv', 'laporan-pengajar.pdf'] as $namaRute) {
            $this->get(route($namaRute))->assertRedirect(route('login'));
        }

        // super_admin, admin_akademik, operator_prodi boleh akses index & ekspor, tapi bukan saya.
        foreach ([$this->superAdmin, $this->adminAkademik, $this->operatorTi] as $pengguna) {
            $this->actingAs($pengguna)->get(route('laporan-pengajar.index'))->assertOk();
            $this->actingAs($pengguna)->get(route('laporan-pengajar.ekspor.xlsx'))->assertOk();
            $this->actingAs($pengguna)->get(route('laporan-pengajar.ekspor.csv'))->assertOk();
            $this->actingAs($pengguna)->get(route('laporan-pengajar.pdf'))->assertOk();
            $this->actingAs($pengguna)->get(route('laporan-pengajar.saya'))->assertForbidden();

            $modul = MenuNavigasi::untuk($pengguna);
            $siakad = collect($modul)->firstWhere('kunci', 'siakad');
            $this->assertNotNull($siakad);
            $labelsSiakad = collect($siakad['items'])->pluck('label')->all();
            $this->assertContains('Laporan Skripsi & Yudisium', $labelsSiakad);
            $this->assertContains('Laporan Pengajaran', $labelsSiakad);
            $this->assertNotContains('Laporan Pengajaran Saya', $labelsSiakad);
        }

        // dosen boleh akses saya & ekspor miliknya, ditolak 403 di index.
        $this->actingAs($this->akunDosenA)->get(route('laporan-pengajar.saya'))->assertOk();
        $this->actingAs($this->akunDosenA)->get(route('laporan-pengajar.ekspor.xlsx'))->assertOk();
        $this->actingAs($this->akunDosenA)->get(route('laporan-pengajar.ekspor.csv'))->assertOk();
        $this->actingAs($this->akunDosenA)->get(route('laporan-pengajar.pdf'))->assertOk();
        $this->actingAs($this->akunDosenA)->get(route('laporan-pengajar.index'))->assertForbidden();

        $labelsDosen = $this->kumpulkanLabelMenu($this->akunDosenA);
        $this->assertContains('Laporan Pengajaran Saya', $labelsDosen);
        $this->assertNotContains('Laporan Pengajaran', $labelsDosen);

        // Role lain ditolak 403 di seluruh rute.
        foreach ([$this->akunMahasiswa, $this->pengguna('admin_keuangan'), $this->pengguna('pustakawan'), $this->pengguna('admin_umum')] as $terlarang) {
            $this->actingAs($terlarang)->get(route('laporan-pengajar.index'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('laporan-pengajar.saya'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('laporan-pengajar.ekspor.xlsx'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('laporan-pengajar.ekspor.csv'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('laporan-pengajar.pdf'))->assertForbidden();

            $labels = $this->kumpulkanLabelMenu($terlarang);
            $this->assertNotContains('Laporan Pengajaran', $labels);
            $this->assertNotContains('Laporan Pengajaran Saya', $labels);
        }
    }

    public function test_perhitungan_service_baris_dan_ringkasan_serta_bebas_n_plus_1(): void
    {
        $service = app(LaporanPengajarService::class);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $laporan = $service->laporanUntukDosen($this->dosenA, $this->taAktif->id);
        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Hanya sedikit query konstan (kelas + count, absensi group, eager load relasi).
        $this->assertLessThanOrEqual(8, $jumlahQuery);

        $this->assertSame(2, $laporan['ringkasan']['total_kelas']);
        $this->assertSame(7, $laporan['ringkasan']['total_sks']);
        $this->assertSame(3, $laporan['ringkasan']['total_mahasiswa']); // 2 di kelasA1 + 1 di kelasA2 (KRS diajukan diabaikan)
        $this->assertEqualsWithDelta(62.5, $laporan['ringkasan']['rata_rata_kehadiran'], 0.01);

        $kelasA1 = $laporan['baris']->firstWhere('kode_kelas', 'A');
        $this->assertNotNull($kelasA1);
        $this->assertSame('TI101', $kelasA1['mata_kuliah_kode']);
        $this->assertSame('Algoritma Pemrograman', $kelasA1['mata_kuliah_nama']);
        $this->assertSame(3, $kelasA1['sks']);
        $this->assertSame($this->prodiTi->nama, $kelasA1['prodi']);
        $this->assertSame('Senin, 08:00–10:30', $kelasA1['hari_jam']);
        $this->assertSame(2, $kelasA1['jumlah_mahasiswa']);
        $this->assertSame(2, $kelasA1['jumlah_pertemuan']);
        $this->assertEqualsWithDelta(75.0, $kelasA1['persentase_kehadiran'], 0.01);

        $kelasA2 = $laporan['baris']->firstWhere('kode_kelas', 'B');
        $this->assertNotNull($kelasA2);
        $this->assertSame(1, $kelasA2['jumlah_mahasiswa']);
        $this->assertSame(4, $kelasA2['jumlah_pertemuan']);
        $this->assertEqualsWithDelta(50.0, $kelasA2['persentase_kehadiran'], 0.01);
    }

    public function test_index_default_tahun_aktif_dan_filter_bekerja_benar(): void
    {
        // Default: hanya tahun akademik aktif -> kelasA1, kelasA2, kelasB1 tampil; kelasALama (kode Z) tidak tampil.
        $this->actingAs($this->adminAkademik)
            ->get(route('laporan-pengajar.index'))
            ->assertOk()
            ->assertSee('Dr. Andi Wijaya')
            ->assertSee('Siti Rahma, M.Kom.')
            ->assertSee('Algoritma Pemrograman')
            ->assertSee('Sistem Informasi Manajemen')
            ->assertSee('62,50%')
            ->assertDontSee('R-103');

        // Filter tahun akademik lama -> hanya kelasALama tampil.
        $this->actingAs($this->adminAkademik)
            ->get(route('laporan-pengajar.index', ['tahun_akademik_id' => $this->taLama->id]))
            ->assertOk()
            ->assertSee('R-103')
            ->assertDontSee('Sistem Informasi Manajemen')
            ->assertViewHas('grupDosen', fn ($grup) => $grup->count() === 1 && $grup->first()['dosen']->id === $this->dosenA->id);

        // Filter semua tahun akademik (kosong).
        $this->actingAs($this->adminAkademik)
            ->get(route('laporan-pengajar.index', ['tahun_akademik_id' => '']))
            ->assertOk()
            ->assertSee('R-101')
            ->assertSee('R-103')
            ->assertSee('R-201');

        // Filter prodi SI.
        $this->actingAs($this->adminAkademik)
            ->get(route('laporan-pengajar.index', ['prodi_id' => $this->prodiSi->id]))
            ->assertOk()
            ->assertSee('Sistem Informasi Manajemen')
            ->assertDontSee('Algoritma Pemrograman')
            ->assertViewHas('grupDosen', fn ($grup) => $grup->count() === 1 && $grup->first()['dosen']->id === $this->dosenB->id);

        // Filter dosen_id.
        $this->actingAs($this->adminAkademik)
            ->get(route('laporan-pengajar.index', ['dosen_id' => $this->dosenA->id]))
            ->assertOk()
            ->assertSee('Algoritma Pemrograman')
            ->assertDontSee('Sistem Informasi Manajemen')
            ->assertViewHas('grupDosen', fn ($grup) => $grup->count() === 1 && $grup->first()['dosen']->id === $this->dosenA->id);

        // Filter cari nama.
        $this->actingAs($this->adminAkademik)
            ->get(route('laporan-pengajar.index', ['cari' => 'Rahma']))
            ->assertOk()
            ->assertSee('Sistem Informasi Manajemen')
            ->assertDontSee('Algoritma Pemrograman')
            ->assertViewHas('grupDosen', fn ($grup) => $grup->count() === 1 && $grup->first()['dosen']->id === $this->dosenB->id);

        // Filter cari NIDN.
        $this->actingAs($this->adminAkademik)
            ->get(route('laporan-pengajar.index', ['cari' => '0501018501']))
            ->assertOk()
            ->assertSee('Algoritma Pemrograman')
            ->assertDontSee('Sistem Informasi Manajemen')
            ->assertViewHas('grupDosen', fn ($grup) => $grup->count() === 1 && $grup->first()['dosen']->id === $this->dosenA->id);
    }

    public function test_operator_prodi_tidak_bisa_lihat_atau_ekspor_prodi_lain(): void
    {
        // Mencoba memaksa prodi_id SI dan dosen_id prodi SI tetap terkunci ke prodi TI.
        $this->actingAs($this->operatorTi)
            ->get(route('laporan-pengajar.index', ['prodi_id' => $this->prodiSi->id]))
            ->assertOk()
            ->assertSee('Dr. Andi Wijaya')
            ->assertDontSee('Siti Rahma, M.Kom.')
            ->assertDontSee('Sistem Informasi Manajemen');

        $this->actingAs($this->operatorTi)
            ->get(route('laporan-pengajar.index', ['dosen_id' => $this->dosenB->id]))
            ->assertOk()
            ->assertDontSee('Siti Rahma, M.Kom.')
            ->assertSee('Belum ada data pengajaran sesuai filter yang dipilih.');

        // Ekspor CSV oleh operator TI dengan parameter prodi SI tetap hanya berisi data TI.
        $resCsv = $this->actingAs($this->operatorTi)
            ->get(route('laporan-pengajar.ekspor.csv', ['prodi_id' => $this->prodiSi->id]));
        $resCsv->assertOk();
        $barisCsv = $this->bacaCsv($resCsv->baseResponse);
        $nidnList = array_column(array_slice($barisCsv, 1), 0);
        $this->assertContains('0501018501', $nidnList);
        $this->assertNotContains('0502028602', $nidnList);

        // Ekspor PDF oleh operator TI dengan parameter prodi SI hanya memuat kelas TI.
        $resPdf = $this->actingAs($this->operatorTi)
            ->get(route('laporan-pengajar.pdf', ['prodi_id' => $this->prodiSi->id]));
        $resPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $resPdf->getContent());
    }

    public function test_dosen_saya_hanya_melihat_dan_mengekspor_miliknya_sendiri(): void
    {
        $this->actingAs($this->akunDosenA)
            ->get(route('laporan-pengajar.saya'))
            ->assertOk()
            ->assertSee('Dr. Andi Wijaya')
            ->assertSee('Algoritma Pemrograman')
            ->assertSee('Struktur Data')
            ->assertSee('62,50%')
            ->assertDontSee('Sistem Informasi Manajemen')
            ->assertDontSee('R-103');

        // Mencoba ekspor dosen B via query param tetap terkunci ke dosen A.
        $resCsv = $this->actingAs($this->akunDosenA)
            ->get(route('laporan-pengajar.ekspor.csv', ['dosen_id' => $this->dosenB->id]));
        $resCsv->assertOk();
        $barisCsv = $this->bacaCsv($resCsv->baseResponse);
        $this->assertCount(3, $barisCsv); // 1 header + 2 kelas dosenA di TA aktif
        $nidnList = array_unique(array_column(array_slice($barisCsv, 1), 0));
        $this->assertSame(['0501018501'], array_values($nidnList));

        // Akun dosen tanpa relasi Dosen tetap tampil aman tanpa error 500.
        $dosenTanpaProfil = $this->pengguna('dosen');
        $this->actingAs($dosenTanpaProfil)
            ->get(route('laporan-pengajar.saya'))
            ->assertOk()
            ->assertSee('Akun ini belum terhubung ke data dosen.');
    }

    public function test_unduhan_pdf_xlsx_dan_csv_valid(): void
    {
        // PDF valid + header instansi dari PengaturanSistem.
        $resPdf = $this->actingAs($this->adminAkademik)
            ->get(route('laporan-pengajar.pdf'));
        $resPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resPdf->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $resPdf->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $resPdf->getContent());
        $this->assertGreaterThan(1000, strlen((string) $resPdf->getContent()));

        // Pastikan HTML PDF memuat kop instansi dari PengaturanSistem dan ringkasan dosen.
        $service = app(LaporanPengajarService::class);
        $filter = $service->normalisasiFilter([], $this->adminAkademik);
        $hasil = $service->susunLaporan($filter);
        $htmlPdf = view('laporan-pengajar.pdf', [
            'judul' => 'Laporan Pengajaran Dosen',
            'keterangan' => $service->teksFilter($filter),
            'modeSaya' => false,
            'grupDosen' => $hasil['dosen'],
            'ringkasan' => $hasil['ringkasan'],
        ])->render();
        $this->assertStringContainsString('STMIK Nusantara Uji', $htmlPdf);
        $this->assertStringContainsString('Dr. Andi Wijaya', $htmlPdf);
        $this->assertStringContainsString('Siti Rahma, M.Kom.', $htmlPdf);
        $this->assertStringContainsString('62,50%', $htmlPdf);

        // XLSX valid & terbaca oleh OpenSpout.
        $resXlsx = $this->actingAs($this->adminAkademik)
            ->get(route('laporan-pengajar.ekspor.xlsx'));
        $resXlsx->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $resXlsx->headers->get('Content-Type'),
        );
        $this->assertInstanceOf(BinaryFileResponse::class, $resXlsx->baseResponse);
        $barisXlsx = $this->bacaXlsx($resXlsx->baseResponse);
        $this->assertSame('NIDN', $barisXlsx[0][0]);
        $this->assertSame('Mata Kuliah', $barisXlsx[0][8]);
        $this->assertSame('Kehadiran (%)', $barisXlsx[0][16]);
        // 1 header + 3 kelas TA aktif + 1 baris TOTAL = 5 baris
        $this->assertCount(5, $barisXlsx);
        $this->assertSame('TOTAL', $barisXlsx[4][0]);
        $this->assertEquals(10, $barisXlsx[4][9]); // 3 + 4 + 3 SKS
        $this->assertEquals(4, $barisXlsx[4][14]); // 2 + 1 + 1 mhs

        // CSV valid (UTF-8 BOM, pemisah titik koma) & terbaca oleh OpenSpout.
        $resCsv = $this->actingAs($this->adminAkademik)
            ->get(route('laporan-pengajar.ekspor.csv'));
        $resCsv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $resCsv->headers->get('Content-Type'));
        $this->assertInstanceOf(BinaryFileResponse::class, $resCsv->baseResponse);
        $pathCsv = $resCsv->baseResponse->getFile()->getPathname();
        $this->assertStringStartsWith("\xEF\xBB\xBF", (string) file_get_contents($pathCsv));
        $barisCsv = $this->bacaCsv($resCsv->baseResponse);
        $this->assertCount(4, $barisCsv); // 1 header + 3 kelas TA aktif
        $this->assertSame('NIDN', $barisCsv[0][0]);
        $this->assertSame('Algoritma Pemrograman', $barisCsv[1][8]);
        $this->assertSame('75', $barisCsv[1][16]);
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
