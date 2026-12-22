<?php

namespace Tests\Feature;

use App\Models\AnggotaPerpustakaan;
use App\Models\Buku;
use App\Models\EksemplarBuku;
use App\Models\KategoriBuku;
use App\Models\Peminjaman;
use App\Models\Prodi;
use App\Models\User;
use App\Services\LaporanPerpustakaanService;
use App\Services\PerpustakaanService;
use App\Support\MenuNavigasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\CSV\Options as CsvReaderOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Tests\MembuatDataPenunjang;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch17PerpustakaanBagianC1Test extends TestCase
{
    use MembuatDataPenunjang;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private User $pustakawan;

    private User $superAdmin;

    private User $adminAkademik;

    private User $adminUmum;

    private User $akunMhs1;

    private User $akunDosen;

    private AnggotaPerpustakaan $anggota1;

    private AnggotaPerpustakaan $anggota2;

    private AnggotaPerpustakaan $anggotaDosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi('TI');
        $this->pustakawan = $this->pengguna('pustakawan');
        $this->pustakawan->update(['name' => 'Pustakawan Utama']);
        $this->superAdmin = $this->pengguna('super_admin');
        $this->adminAkademik = $this->pengguna('admin_akademik');
        $this->adminUmum = $this->pengguna('admin_umum');

        $mhs1 = $this->buatMahasiswa($this->prodi, ['nama' => 'Budi Santoso']);
        $mhs2 = $this->buatMahasiswa($this->prodi, ['nama' => 'Siti Aminah']);
        $dosen = $this->buatDosen($this->prodi, '0512345678');

        $this->akunMhs1 = $this->akunUntukMahasiswa($mhs1);
        $this->akunDosen = $this->akunUntukDosen($dosen);

        $this->anggota1 = $this->buatAnggotaMahasiswa($mhs1, ['nomor_anggota' => 'AGT-001']);
        $this->anggota2 = $this->buatAnggotaMahasiswa($mhs2, ['nomor_anggota' => 'AGT-002']);
        $this->anggotaDosen = $this->buatAnggotaDosen($dosen, ['nomor_anggota' => 'AGT-DSN-001']);

        $this->buatPengaturan([
            'denda_per_hari' => 2000,
            'maks_pinjam' => 5,
            'lama_pinjam_hari' => 7,
            'maks_perpanjangan' => 2,
            'denda_maksimal' => 10000,
            'blokir_denda_melebihi' => 100000,
            'blokir_terlambat_hari' => 100,
        ]);
    }

    public function test_akses_laporan_dan_ekspor_per_role_serta_menu_navigasi(): void
    {
        // Tamu dialihkan ke login.
        $this->get(route('perpustakaan.laporan.index'))->assertRedirect(route('login'));

        // Role pengelola perpustakaan boleh mengakses halaman dan ekspor.
        foreach ([$this->pustakawan, $this->superAdmin, $this->adminAkademik] as $pengelola) {
            foreach (array_keys(LaporanPerpustakaanService::JENIS_LAPORAN) as $jenis) {
                $this->actingAs($pengelola)
                    ->get(route('perpustakaan.laporan.index', ['jenis' => $jenis]))
                    ->assertOk();
            }

            $this->actingAs($pengelola)
                ->get(route('perpustakaan.laporan.ekspor.xlsx', ['jenis' => 'koleksi']))
                ->assertOk();
            $this->actingAs($pengelola)
                ->get(route('perpustakaan.laporan.ekspor.csv', ['jenis' => 'koleksi']))
                ->assertOk();

            $labels = $this->kumpulkanLabelMenu($pengelola);
            $this->assertContains('Laporan Perpustakaan', $labels);
        }

        // Mahasiswa, dosen, dan admin_umum ditolak 403.
        foreach ([$this->akunMhs1, $this->akunDosen, $this->adminUmum] as $terlarang) {
            $this->actingAs($terlarang)->get(route('perpustakaan.laporan.index'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('perpustakaan.laporan.ekspor.xlsx'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('perpustakaan.laporan.ekspor.csv'))->assertForbidden();

            $labels = $this->kumpulkanLabelMenu($terlarang);
            $this->assertNotContains('Laporan Perpustakaan', $labels);
        }
    }

    public function test_laporan_daftar_koleksi_dan_filter_kategori_status(): void
    {
        $katTi = KategoriBuku::create(['kode' => '005', 'nama' => 'Pemrograman']);
        $katEko = KategoriBuku::create(['kode' => '330', 'nama' => 'Ekonomi']);

        $bukuTi = $this->buatBuku([
            'judul' => 'Algoritma Pemrograman',
            'pengarang' => 'Rinaldi Munir',
            'penerbit' => 'Informatika',
            'tahun' => 2024,
            'kategori_buku_id' => $katTi->id,
            'kategori' => $katTi->nama,
            'jumlah_salinan' => 3,
            'salinan_tersedia' => 3,
        ]);
        EksemplarBuku::buatOtomatis($bukuTi, 3);

        $bukuEko = $this->buatBuku([
            'judul' => 'Pengantar Ekonomi Mikro',
            'pengarang' => 'Sadono Sukirno',
            'penerbit' => 'Rajawali',
            'tahun' => 2023,
            'kategori_buku_id' => $katEko->id,
            'kategori' => $katEko->nama,
            'jumlah_salinan' => 1,
            'salinan_tersedia' => 1,
        ]);
        EksemplarBuku::buatOtomatis($bukuEko, 1);

        // Pinjam 1 eksemplar buku Ekonomi -> stok habis.
        app(PerpustakaanService::class)->pinjam($this->anggota1, $bukuEko, today(), $this->pustakawan);

        // Semua koleksi.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', ['jenis' => 'koleksi']))
            ->assertOk()
            ->assertSee('Algoritma Pemrograman')
            ->assertSee('Pengantar Ekonomi Mikro')
            ->assertSee('Rinaldi Munir')
            ->assertSee('Sadono Sukirno');

        // Filter kategori TI.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', ['jenis' => 'koleksi', 'kategori' => $katTi->id]))
            ->assertOk()
            ->assertSee('Algoritma Pemrograman')
            ->assertDontSee('Pengantar Ekonomi Mikro');

        // Filter status habis -> hanya Ekonomi.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', ['jenis' => 'koleksi', 'status' => 'habis']))
            ->assertOk()
            ->assertSee('Pengantar Ekonomi Mikro')
            ->assertDontSee('Algoritma Pemrograman');

        // Filter status tersedia -> hanya Algoritma.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', ['jenis' => 'koleksi', 'status' => 'tersedia']))
            ->assertOk()
            ->assertSee('Algoritma Pemrograman')
            ->assertDontSee('Pengantar Ekonomi Mikro');
    }

    public function test_laporan_buku_paling_banyak_dipinjam_dan_filter_tanggal(): void
    {
        $service = app(PerpustakaanService::class);
        $bukuA = $this->buatBuku(['judul' => 'Buku Populer Januari', 'jumlah_salinan' => 5, 'salinan_tersedia' => 5]);
        $bukuB = $this->buatBuku(['judul' => 'Buku Populer Desember', 'jumlah_salinan' => 5, 'salinan_tersedia' => 5]);

        // Januari 2026: Buku A dipinjam 3x.
        for ($i = 0; $i < 3; $i++) {
            $p = $service->pinjam($this->anggota1, $bukuA, Carbon::create(2026, 1, 5 + $i), $this->pustakawan);
            $service->kembalikan($p, Carbon::create(2026, 1, 7 + $i), $this->pustakawan);
        }

        // Desember 2026: Buku B dipinjam 2x, Buku A dipinjam 1x.
        $service->pinjam($this->anggota1, $bukuB, Carbon::create(2026, 12, 10), $this->pustakawan);
        $service->pinjam($this->anggota2, $bukuB, Carbon::create(2026, 12, 11), $this->pustakawan);
        $service->pinjam($this->anggotaDosen, $bukuA, Carbon::create(2026, 12, 12), $this->pustakawan);

        // Rentang penuh 2026: Buku A (4x) di atas Buku B (2x).
        $respFull = $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', [
                'jenis' => 'populer',
                'dari' => '2026-01-01',
                'sampai' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSeeInOrder(['Buku Populer Januari', 'Buku Populer Desember']);

        // Rentang Desember 2026 saja: Buku B (2x) di atas Buku A (1x).
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', [
                'jenis' => 'populer',
                'dari' => '2026-12-01',
                'sampai' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSeeInOrder(['Buku Populer Desember', 'Buku Populer Januari']);

        // Rentang Januari 2026 saja: hanya Buku A yang muncul.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', [
                'jenis' => 'populer',
                'dari' => '2026-01-01',
                'sampai' => '2026-01-31',
            ]))
            ->assertOk()
            ->assertSee('Buku Populer Januari')
            ->assertDontSee('Buku Populer Desember');

        $this->assertSame(200, $respFull->getStatusCode());
    }

    public function test_laporan_peminjaman_aktif_dan_keterlambatan(): void
    {
        $service = app(PerpustakaanService::class);

        $bukuAktif = $this->buatBuku(['judul' => 'Buku Masih Aman', 'jumlah_salinan' => 2, 'salinan_tersedia' => 2]);
        $bukuTelat = $this->buatBuku(['judul' => 'Buku Aktif Telat', 'jumlah_salinan' => 2, 'salinan_tersedia' => 2]);
        $bukuDendaBelumLunas = $this->buatBuku(['judul' => 'Buku Denda Cicilan', 'jumlah_salinan' => 2, 'salinan_tersedia' => 2]);

        EksemplarBuku::buatOtomatis($bukuAktif, 1);
        EksemplarBuku::buatOtomatis($bukuTelat, 1);
        EksemplarBuku::buatOtomatis($bukuDendaBelumLunas, 1);

        // Pinjaman aktif tepat waktu (pinjam hari ini).
        $service->pinjam($this->anggota1, $bukuAktif, today(), $this->pustakawan);

        // Pinjaman aktif terlambat 4 hari (pinjam 11 hari lalu, lama pinjam 7 hari -> JT 4 hari lalu).
        $pTelat = $service->pinjam($this->anggota2, $bukuTelat, today()->subDays(11), $this->pustakawan);
        $kodeTelat = $pTelat->eksemplar->kode_inventaris;

        // Pinjaman sudah dikembalikan terlambat 5 hari -> denda 10.000, bayar sebagian 3.000 -> sisa 7.000.
        $pKembali = $service->pinjam($this->anggotaDosen, $bukuDendaBelumLunas, today()->subDays(15), $this->pustakawan);
        $service->kembalikan($pKembali, today()->subDays(3), $this->pustakawan);
        $service->bayarDenda($pKembali, 3000, 'tunai', today()->subDays(2), $this->pustakawan);

        // Laporan peminjaman aktif: tampil Buku Masih Aman & Buku Aktif Telat, bukan yang sudah kembali.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', [
                'jenis' => 'peminjaman_aktif',
                'dari' => today()->subDays(30)->toDateString(),
                'sampai' => today()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Buku Masih Aman')
            ->assertSee('Buku Aktif Telat')
            ->assertSee($kodeTelat)
            ->assertSee('4 hari')
            ->assertDontSee('Buku Denda Cicilan');

        // Filter peminjaman aktif hanya yang terlambat.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', [
                'jenis' => 'peminjaman_aktif',
                'dari' => today()->subDays(30)->toDateString(),
                'sampai' => today()->toDateString(),
                'status' => 'terlambat',
            ]))
            ->assertOk()
            ->assertSee('Buku Aktif Telat')
            ->assertDontSee('Buku Masih Aman');

        // Laporan keterlambatan: tampil aktif terlambat (denda berjalan 4 * 2000 = 8.000) dan denda belum lunas (7.000).
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', [
                'jenis' => 'keterlambatan',
                'dari' => today()->subDays(30)->toDateString(),
                'sampai' => today()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Buku Aktif Telat')
            ->assertSee('Buku Denda Cicilan')
            ->assertSee('Rp 8.000')
            ->assertSee('Rp 7.000')
            ->assertDontSee('Buku Masih Aman');

        // Filter keterlambatan: hanya belum_lunas.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', [
                'jenis' => 'keterlambatan',
                'dari' => today()->subDays(30)->toDateString(),
                'sampai' => today()->toDateString(),
                'status' => 'belum_lunas',
            ]))
            ->assertOk()
            ->assertSee('Buku Denda Cicilan')
            ->assertDontSee('Buku Aktif Telat');
    }

    public function test_laporan_rekap_sirkulasi_per_bulan_dan_rekap_denda(): void
    {
        $service = app(PerpustakaanService::class);
        $buku = $this->buatBuku(['judul' => 'Kalkulus Dasar', 'jumlah_salinan' => 5, 'salinan_tersedia' => 5]);

        // November 2026: 1 pinjam, 1 perpanjangan, dikembalikan terlambat pada November 2026.
        $pNov = $service->pinjam($this->anggota1, $buku, Carbon::create(2026, 11, 1), $this->pustakawan);
        $pNov->update([
            'jumlah_perpanjangan' => 1,
            'tanggal_perpanjangan_terakhir' => '2026-11-05',
            'jatuh_tempo' => '2026-11-15',
        ]);
        $service->kembalikan($pNov->fresh(), Carbon::create(2026, 11, 18), $this->pustakawan); // telat 3 hari => denda 6.000
        $service->bayarDenda($pNov->fresh(), 4000, 'qris', Carbon::create(2026, 11, 20), $this->pustakawan, 'Cicilan QRIS');

        // Desember 2026: 1 pinjam kembali telat 5 hari => denda 10.000 (dibebaskan).
        $pDes = $service->pinjam($this->anggota2, $buku, Carbon::create(2026, 12, 1), $this->pustakawan);
        $service->kembalikan($pDes, Carbon::create(2026, 12, 13), $this->pustakawan);
        $service->bebaskanDenda($pDes->fresh(), 'Keringanan akademik', $this->pustakawan);

        // Cek sirkulasi bulanan Nov-Des 2026.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', [
                'jenis' => 'sirkulasi_bulanan',
                'dari' => '2026-11-01',
                'sampai' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSee('November 2026')
            ->assertSee('Desember 2026');

        // Filter hanya November 2026.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', [
                'jenis' => 'sirkulasi_bulanan',
                'dari' => '2026-11-01',
                'sampai' => '2026-11-30',
            ]))
            ->assertOk()
            ->assertSee('November 2026')
            ->assertDontSee('Desember 2026');

        // Cek rekap denda Nov-Des 2026:
        // Total denda = 6.000 + 10.000 = 16.000
        // Dibayar = 4.000
        // Dibebaskan = 10.000
        // Belum lunas = 2.000
        $serviceLaporan = app(LaporanPerpustakaanService::class);
        $rekap = $serviceLaporan->hitungRekapDenda($serviceLaporan->normalisasiFilter([
            'jenis' => 'denda',
            'dari' => '2026-11-01',
            'sampai' => '2026-12-31',
        ]));
        $this->assertSame(16000.0, $rekap['total_denda']);
        $this->assertSame(4000.0, $rekap['dibayar']);
        $this->assertSame(10000.0, $rekap['dibebaskan']);
        $this->assertSame(2000.0, $rekap['belum_lunas']);

        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', [
                'jenis' => 'denda',
                'dari' => '2026-11-01',
                'sampai' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSee('Rp 16.000')
            ->assertSee('Rp 4.000')
            ->assertSee('Rp 10.000')
            ->assertSee('Rp 2.000')
            ->assertSee('Budi Santoso')
            ->assertSee('Pustakawan Utama')
            ->assertSee('QRIS');

        // Filter metode tunai -> pembayaran QRIS tidak tampil.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.laporan.index', [
                'jenis' => 'denda',
                'dari' => '2026-11-01',
                'sampai' => '2026-12-31',
                'status' => 'tunai',
            ]))
            ->assertOk()
            ->assertDontSee('Cicilan QRIS');
    }

    public function test_ekspor_xlsx_dan_csv_untuk_semua_laporan_memakai_openspout(): void
    {
        $service = app(PerpustakaanService::class);
        $buku = $this->buatBuku([
            'judul' => 'Jaringan Komputer Terapan',
            'pengarang' => 'Andrew Tanenbaum',
            'penerbit' => 'Erlangga',
            'tahun' => 2025,
            'jumlah_salinan' => 3,
            'salinan_tersedia' => 3,
        ]);
        EksemplarBuku::buatOtomatis($buku, 3);

        $pAktif = $service->pinjam($this->anggota1, $buku, today()->subDays(10), $this->pustakawan);
        $pLunas = $service->pinjam($this->anggota2, $buku, today()->subDays(14), $this->pustakawan);
        $service->kembalikan($pLunas, today()->subDays(3), $this->pustakawan);
        $service->bayarDenda($pLunas->fresh(), 5000, 'tunai', today()->subDays(2), $this->pustakawan, 'Pembayaran uji ekspor');

        $pFilter = [
            'dari' => today()->subDays(30)->toDateString(),
            'sampai' => today()->toDateString(),
        ];

        $ekspektasiTeks = [
            'koleksi' => 'Jaringan Komputer Terapan',
            'populer' => 'Jaringan Komputer Terapan',
            'peminjaman_aktif' => $pAktif->eksemplar->kode_inventaris,
            'keterlambatan' => 'Budi Santoso',
            'sirkulasi_bulanan' => 'TOTAL',
            'denda' => 'Pembayaran uji ekspor',
        ];

        $tanggal = now()->format('Y-m-d');

        foreach (LaporanPerpustakaanService::JENIS_LAPORAN as $jenis => $meta) {
            $params = array_merge($pFilter, ['jenis' => $jenis]);

            // XLSX
            $xlsxResp = $this->actingAs($this->pustakawan)
                ->get(route('perpustakaan.laporan.ekspor.xlsx', $params))
                ->assertOk();

            $this->assertStringContainsString('spreadsheetml', (string) $xlsxResp->headers->get('Content-Type'));
            $this->assertStringContainsString(
                'laporan-'.$meta['slug'].'-perpustakaan-'.$tanggal.'.xlsx',
                (string) $xlsxResp->headers->get('Content-Disposition'),
            );

            $isiXlsx = $this->bacaXlsxKeTeks($xlsxResp->getFile()->getPathname());
            $this->assertStringContainsString($ekspektasiTeks[$jenis], $isiXlsx);

            // CSV
            $csvResp = $this->actingAs($this->pustakawan)
                ->get(route('perpustakaan.laporan.ekspor.csv', $params))
                ->assertOk();

            $this->assertStringContainsString('text/csv', (string) $csvResp->headers->get('Content-Type'));
            $this->assertStringContainsString(
                'laporan-'.$meta['slug'].'-perpustakaan-'.$tanggal.'.csv',
                (string) $csvResp->headers->get('Content-Disposition'),
            );

            $isiCsv = $this->bacaCsvKeTeks($csvResp->getFile()->getPathname());
            $this->assertStringContainsString($ekspektasiTeks[$jenis], $isiCsv);
        }
    }

    public function test_query_laporan_bebas_n_plus_satu(): void
    {
        $service = app(PerpustakaanService::class);
        $hitungQueryData = function (string $jenis): int {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $this->actingAs($this->pustakawan)
                ->get(route('perpustakaan.laporan.index', ['jenis' => $jenis]))
                ->assertOk();

            $log = DB::getQueryLog();
            DB::disableQueryLog();

            return count(array_filter(
                $log,
                fn (array $q) => ! str_contains($q['query'], 'pragma_table_xinfo')
                    && ! str_contains($q['query'], 'sqlite_master'),
            ));
        };

        // Catat baseline dengan sedikit data (1 buku / 1 pinjaman).
        $kategori = KategoriBuku::create(['kode' => '004', 'nama' => 'Komputer']);
        $bukuAwal = $this->buatBuku([
            'judul' => 'Buku Baseline',
            'kategori_buku_id' => $kategori->id,
            'kategori' => $kategori->nama,
            'jumlah_salinan' => 3,
            'salinan_tersedia' => 3,
        ]);
        EksemplarBuku::buatOtomatis($bukuAwal, 2);
        $pAwal = $service->pinjam($this->anggota1, $bukuAwal, today()->subDays(10), $this->pustakawan);
        $service->kembalikan($pAwal, today()->subDays(1), $this->pustakawan);
        $service->bayarDenda($pAwal->fresh(), 2000, 'tunai', today(), $this->pustakawan);
        $pAktifAwal = $service->pinjam($this->anggota2, $bukuAwal, today()->subDays(10), $this->pustakawan);
        $this->assertNotNull($pAktifAwal);

        $baseline = [];
        foreach (array_keys(LaporanPerpustakaanService::JENIS_LAPORAN) as $jenis) {
            $baseline[$jenis] = $hitungQueryData($jenis);
        }

        // Tambahkan banyak baris baru; jumlah query harus tetap konstan (tidak tumbuh mengikuti N).
        for ($i = 1; $i <= 6; $i++) {
            $buku = $this->buatBuku([
                'judul' => 'Buku Eager '.$i,
                'kategori_buku_id' => $kategori->id,
                'kategori' => $kategori->nama,
                'jumlah_salinan' => 3,
                'salinan_tersedia' => 3,
            ]);
            EksemplarBuku::buatOtomatis($buku, 2);

            $anggota = $i % 2 === 0 ? $this->anggota1 : $this->anggota2;
            $p = $service->pinjam($anggota, $buku, today()->subDays(10), $this->pustakawan);
            if ($i > 3) {
                $service->kembalikan($p, today()->subDays(1), $this->pustakawan);
                $service->bayarDenda($p->fresh(), 2000, 'tunai', today(), $this->pustakawan);
            }
        }

        foreach (array_keys(LaporanPerpustakaanService::JENIS_LAPORAN) as $jenis) {
            $sesudah = $hitungQueryData($jenis);
            $this->assertLessThanOrEqual(
                $baseline[$jenis],
                $sesudah,
                "Indikasi N+1 pada laporan {$jenis}: baseline {$baseline[$jenis]} query, sesudah {$sesudah} query.",
            );
        }
    }

    /**
     * @return array<int, string>
     */
    private function kumpulkanLabelMenu(User $user): array
    {
        $labels = [];
        foreach (MenuNavigasi::untuk($user) as $modul) {
            foreach ($modul['items'] as $item) {
                $labels[] = $item['label'];
            }
        }

        return $labels;
    }

    private function bacaXlsxKeTeks(string $path): string
    {
        $reader = new XlsxReader;
        $reader->open($path);
        $baris = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $baris[] = implode(' | ', array_map(fn ($cell) => (string) $cell->getValue(), $row->getCells()));
                }
                break;
            }
        } finally {
            $reader->close();
        }

        return implode("\n", $baris);
    }

    private function bacaCsvKeTeks(string $path): string
    {
        $options = new CsvReaderOptions;
        $options->FIELD_DELIMITER = ';';

        $reader = new CsvReader($options);
        $reader->open($path);
        $baris = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $baris[] = implode(' | ', array_map(fn ($cell) => (string) $cell->getValue(), $row->getCells()));
                }
                break;
            }
        } finally {
            $reader->close();
        }

        return implode("\n", $baris);
    }
}
