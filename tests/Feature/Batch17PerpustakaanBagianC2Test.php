<?php

namespace Tests\Feature;

use App\Models\AnggotaPerpustakaan;
use App\Models\Buku;
use App\Models\EksemplarBuku;
use App\Models\KategoriBuku;
use App\Models\Peminjaman;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\ReservasiPerpustakaan;
use App\Models\User;
use App\Services\PerpustakaanService;
use App\Services\QrCodeService;
use App\Support\MenuNavigasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\MembuatDataPenunjang;
use Tests\MembuatDataSiakad;
use Tests\Support\MembacaPdf;
use Tests\TestCase;

class Batch17PerpustakaanBagianC2Test extends TestCase
{
    use MembacaPdf;
    use MembuatDataPenunjang;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private User $pustakawan;

    private User $superAdmin;

    private User $adminAkademik;

    private User $adminUmum;

    private User $akunMhs1;

    private User $akunMhs2;

    private User $akunDosen;

    private AnggotaPerpustakaan $anggota1;

    private AnggotaPerpustakaan $anggota2;

    private AnggotaPerpustakaan $anggotaDosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi('TI');
        $this->pustakawan = $this->pengguna('pustakawan');
        $this->pustakawan->update(['name' => 'Petugas Sirkulasi Uji']);
        $this->superAdmin = $this->pengguna('super_admin');
        $this->adminAkademik = $this->pengguna('admin_akademik');
        $this->adminUmum = $this->pengguna('admin_umum');

        $mhs1 = $this->buatMahasiswa($this->prodi, ['nim' => '2024TI001', 'nama' => 'Budi Santoso']);
        $mhs2 = $this->buatMahasiswa($this->prodi, ['nim' => '2024TI002', 'nama' => 'Siti Aminah']);
        $dosen = $this->buatDosen($this->prodi, '0512345678');

        $this->akunMhs1 = $this->akunUntukMahasiswa($mhs1);
        $this->akunMhs2 = $this->akunUntukMahasiswa($mhs2);
        $this->akunDosen = $this->akunUntukDosen($dosen);

        $this->anggota1 = $this->buatAnggotaMahasiswa($mhs1, ['nomor_anggota' => 'AGT-C2-001']);
        $this->anggota2 = $this->buatAnggotaMahasiswa($mhs2, ['nomor_anggota' => 'AGT-C2-002']);
        $this->anggotaDosen = $this->buatAnggotaDosen($dosen, ['nomor_anggota' => 'AGT-C2-DSN']);

        PengaturanSistem::aktif()->update([
            'nama_institusi' => 'Institut Uji C2',
            'nama_perpustakaan' => 'Perpustakaan Pusat Nusantara',
            'nama_kepala_pustakawan' => 'Dr. Ratna Pustaka',
            'templat_keuangan' => 'klasik_kotak',
            'dokumen_tampilkan_logo' => false,
            'dokumen_warna_aksen' => 'hijau_hutan',
            'dokumen_footer' => 'Footer Perpustakaan Batch 17C2',
        ]);

        $this->buatPengaturan([
            'denda_per_hari' => 2000,
            'maks_pinjam' => 5,
            'lama_pinjam_hari' => 7,
            'maks_perpanjangan' => 2,
            'denda_maksimal' => 50000,
            'blokir_denda_melebihi' => 100000,
            'blokir_terlambat_hari' => 100,
        ]);
    }

    public function test_pdf_bukti_peminjaman_inline_dan_unduh_mengikuti_templat_batch_14(): void
    {
        $buku = $this->buatBuku([
            'judul' => 'Arsitektur Perangkat Lunak',
            'pengarang' => 'Robert Martin',
            'lokasi_rak' => 'Rak A-01',
            'jumlah_salinan' => 1,
            'salinan_tersedia' => 1,
        ]);
        $eks = EksemplarBuku::create([
            'buku_id' => $buku->id,
            'kode_inventaris' => 'INV-APL-001',
            'status' => 'tersedia',
            'lokasi_rak' => 'Rak A-01',
        ]);

        $peminjaman = app(PerpustakaanService::class)->pinjam(
            $this->anggota1,
            $buku,
            Carbon::parse('2026-12-01'),
            $this->pustakawan,
            $eks,
        );

        foreach (array_keys(PengaturanSistem::pilihanTemplatKeuangan()) as $templat) {
            PengaturanSistem::aktif()->update([
                'templat_keuangan' => $templat,
                'dokumen_footer' => 'Footer Uji '.$templat,
            ]);

            $resInline = $this->actingAs($this->pustakawan)
                ->get(route('perpustakaan.peminjaman.bukti', ['peminjaman' => $peminjaman, 'jenis' => 'pinjam']));
            $resUnduh = $this->actingAs($this->pustakawan)
                ->get(route('perpustakaan.peminjaman.bukti', ['peminjaman' => $peminjaman, 'jenis' => 'pinjam', 'unduh' => 1]));

            $pdfInline = $this->assertBerkasPdf($resInline, false);
            $pdfUnduh = $this->assertBerkasPdf($resUnduh, true);

            $teksInline = $this->teksPdf($pdfInline);
            $teksUnduh = $this->teksPdf($pdfUnduh);

            $this->assertStringContainsString('Bukti Peminjaman Buku', $teksInline);
            $this->assertStringContainsString('Perpustakaan Pusat Nusantara', $teksInline);
            $this->assertStringContainsString('Dr. Ratna Pustaka', $teksInline);
            $this->assertStringContainsString('Budi Santoso', $teksInline);
            $this->assertStringContainsString('AGT-C2-001', $teksInline);
            $this->assertStringContainsString('INV-APL-001', $teksInline);
            $this->assertStringContainsString('Arsitektur Perangkat Lunak', $teksInline);
            $this->assertStringContainsString('Rak A-01', $teksInline);
            $this->assertStringContainsString('Peminjam / Anggota', $teksInline);
            $this->assertStringContainsString('Footer Uji '.$templat, $teksInline);

            $this->assertSame($this->normalisasiPdf($teksInline), $this->normalisasiPdf($teksUnduh));
        }

        // Bukti pengembalian belum tersedia bila status masih dipinjam.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.peminjaman.bukti', ['peminjaman' => $peminjaman, 'jenis' => 'kembali']))
            ->assertStatus(422);
    }

    public function test_pdf_bukti_pengembalian_memuat_kondisi_dan_rincian_denda(): void
    {
        $service = app(PerpustakaanService::class);
        $buku1 = $this->buatBuku([
            'judul' => 'Struktur Data Modern',
            'lokasi_rak' => 'Rak B-02',
            'jumlah_salinan' => 2,
            'salinan_tersedia' => 2,
        ]);
        $eks1 = EksemplarBuku::create([
            'buku_id' => $buku1->id,
            'kode_inventaris' => 'INV-SDM-001',
            'status' => 'tersedia',
            'lokasi_rak' => 'Rak B-02',
        ]);
        $eks2 = EksemplarBuku::create([
            'buku_id' => $buku1->id,
            'kode_inventaris' => 'INV-SDM-002',
            'status' => 'tersedia',
            'lokasi_rak' => 'Rak B-02',
        ]);

        // Transaksi 1: kembali terlambat, kondisi rusak, bayar sebagian.
        $pinjam1 = $service->pinjam($this->anggota1, $buku1, Carbon::parse('2026-12-01'), $this->pustakawan, $eks1);
        $pinjam1 = $service->kembalikan($pinjam1, Carbon::parse('2026-12-13'), $this->pustakawan, 'rusak', 'Sampul robek');
        $service->bayarDenda($pinjam1, 4000, 'tunai', Carbon::parse('2026-12-13'), $this->pustakawan, 'Cicilan pertama');

        $teks1 = $this->teksPdf($this->assertBerkasPdf(
            $this->actingAs($this->pustakawan)->get(route('perpustakaan.peminjaman.bukti', ['peminjaman' => $pinjam1, 'jenis' => 'kembali'])),
        ));

        $this->assertStringContainsString('Bukti Pengembalian Buku', $teks1);
        $this->assertStringContainsString('Rusak', $teks1);
        $this->assertStringContainsString('INV-SDM-001', $teks1);
        $this->assertStringContainsString('10.000', $teks1); // 5 hari x 2.000
        $this->assertStringContainsString('4.000', $teks1);  // dibayar
        $this->assertStringContainsString('6.000', $teks1);  // sisa
        $this->assertStringContainsString('Cicilan pertama', $teks1);

        // Transaksi 2: denda dibebaskan.
        $pinjam2 = $service->pinjam($this->anggota2, $buku1, Carbon::parse('2026-12-01'), $this->pustakawan, $eks2);
        $pinjam2 = $service->kembalikan($pinjam2, Carbon::parse('2026-12-11'), $this->pustakawan, 'baik');
        $service->bebaskanDenda($pinjam2, 'Kebijakan khusus', $this->pustakawan);

        $teks2 = $this->teksPdf($this->assertBerkasPdf(
            $this->actingAs($this->pustakawan)->get(route('perpustakaan.peminjaman.bukti', $pinjam2)),
        ));

        $this->assertStringContainsString('Bukti Pengembalian Buku', $teks2);
        $this->assertStringContainsString('Dibebaskan', $teks2);
        $this->assertStringContainsString('Kebijakan khusus', $teks2);
        $this->assertStringContainsString('6.000', $teks2); // 3 hari x 2.000 dibebaskan
    }

    public function test_akses_bukti_label_dan_menu_per_role(): void
    {
        $buku = $this->buatBuku([
            'judul' => 'Jaringan Komputer',
            'lokasi_rak' => 'Rak C-03',
            'jumlah_salinan' => 2,
            'salinan_tersedia' => 2,
        ]);
        $eks1 = EksemplarBuku::create([
            'buku_id' => $buku->id,
            'kode_inventaris' => 'INV-JARKOM-01',
            'status' => 'tersedia',
            'lokasi_rak' => 'Rak C-03',
        ]);
        $eks2 = EksemplarBuku::create([
            'buku_id' => $buku->id,
            'kode_inventaris' => 'INV-JARKOM-02',
            'status' => 'tersedia',
            'lokasi_rak' => 'Rak C-03',
        ]);

        $pinjamMhs1 = app(PerpustakaanService::class)->pinjam($this->anggota1, $buku, today(), $this->pustakawan, $eks1);
        $pinjamDosen = app(PerpustakaanService::class)->pinjam($this->anggotaDosen, $buku, today(), $this->pustakawan, $eks2);

        // Tamu dialihkan ke login.
        $this->get(route('perpustakaan.peminjaman.bukti', $pinjamMhs1))->assertRedirect(route('login'));
        $this->get(route('perpustakaan.label.index'))->assertRedirect(route('login'));
        $this->get(route('perpustakaan.label.pdf'))->assertRedirect(route('login'));
        $this->get(route('perpustakaan.eksemplar.label', $eks1))->assertRedirect(route('login'));

        // Mahasiswa 1 boleh lihat/unduh bukti miliknya sendiri, ditolak untuk milik dosen.
        $this->assertBerkasPdf($this->actingAs($this->akunMhs1)->get(route('perpustakaan.peminjaman.bukti', $pinjamMhs1)), false);
        $this->assertBerkasPdf($this->actingAs($this->akunMhs1)->get(route('perpustakaan.peminjaman.bukti', ['peminjaman' => $pinjamMhs1, 'unduh' => 1])), true);
        $this->actingAs($this->akunMhs1)->get(route('perpustakaan.peminjaman.bukti', $pinjamDosen))->assertForbidden();
        $this->actingAs($this->akunMhs2)->get(route('perpustakaan.peminjaman.bukti', $pinjamMhs1))->assertForbidden();

        // Dosen boleh bukti miliknya sendiri, ditolak bukti mahasiswa.
        $this->assertBerkasPdf($this->actingAs($this->akunDosen)->get(route('perpustakaan.peminjaman.bukti', ['peminjaman' => $pinjamDosen, 'unduh' => 1])), true);
        $this->actingAs($this->akunDosen)->get(route('perpustakaan.peminjaman.bukti', $pinjamMhs1))->assertForbidden();

        // Admin umum tidak boleh cetak bukti transaksi orang lain maupun label QR.
        $this->actingAs($this->adminUmum)->get(route('perpustakaan.peminjaman.bukti', $pinjamMhs1))->assertForbidden();

        // Semua petugas perpustakaan boleh bukti dan label QR + melihat menu Label QR Eksemplar.
        foreach ([$this->pustakawan, $this->superAdmin, $this->adminAkademik] as $petugas) {
            $this->assertBerkasPdf($this->actingAs($petugas)->get(route('perpustakaan.peminjaman.bukti', $pinjamMhs1)));
            $this->actingAs($petugas)->get(route('perpustakaan.label.index'))->assertOk();
            $this->assertBerkasPdf($this->actingAs($petugas)->get(route('perpustakaan.label.pdf')));
            $this->assertBerkasPdf($this->actingAs($petugas)->get(route('perpustakaan.eksemplar.label', $eks1)));
            $this->assertContains('Label QR Eksemplar', $this->kumpulkanLabelMenu($petugas));
        }

        // Mahasiswa, dosen, dan admin_umum dilarang mengakses halaman/PDF label QR.
        foreach ([$this->akunMhs1, $this->akunDosen, $this->adminUmum] as $terlarang) {
            $this->actingAs($terlarang)->get(route('perpustakaan.label.index'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('perpustakaan.label.pdf'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('perpustakaan.eksemplar.label', $eks1))->assertForbidden();
            $this->assertNotContains('Label QR Eksemplar', $this->kumpulkanLabelMenu($terlarang));
        }
    }

    public function test_label_qr_satuan_dan_batch_filter_kategori_rak_memuat_qr_dan_info(): void
    {
        $katTi = KategoriBuku::create(['kode' => 'TI', 'nama' => 'Teknik Informatika']);
        $katEk = KategoriBuku::create(['kode' => 'EK', 'nama' => 'Ekonomi']);

        $bukuTi = $this->buatBuku([
            'judul' => 'Pemrograman PHP Modern',
            'kategori_buku_id' => $katTi->id,
            'lokasi_rak' => 'Rak TI-01',
        ]);
        $bukuEk = $this->buatBuku([
            'judul' => 'Pengantar Akuntansi',
            'kategori_buku_id' => $katEk->id,
            'lokasi_rak' => 'Rak EK-02',
        ]);

        $eksTi = EksemplarBuku::create([
            'buku_id' => $bukuTi->id,
            'kode_inventaris' => 'INV-PHP-001',
            'status' => 'tersedia',
            'lokasi_rak' => 'Rak TI-01',
        ]);
        $eksEk = EksemplarBuku::create([
            'buku_id' => $bukuEk->id,
            'kode_inventaris' => 'INV-AKT-002',
            'status' => 'tersedia',
            'lokasi_rak' => 'Rak EK-02',
        ]);

        // Pastikan QrCodeService menghasilkan SVG valid yang memuat matriks QR.
        $qrSvg = app(QrCodeService::class)->svg('INV-PHP-001', 120);
        $this->assertStringContainsString('<svg', $qrSvg);
        $this->assertStringContainsString('<path', $qrSvg);

        // Halaman pratinjau filter kategori menampilkan data URI QR dan hanya item sesuai filter.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.label.index', ['kategori' => $katTi->id]))
            ->assertOk()
            ->assertSee('data:image/svg+xml;base64,', false)
            ->assertSee('INV-PHP-001')
            ->assertSee('Pemrograman PHP Modern')
            ->assertSee('Rak TI-01')
            ->assertDontSee('INV-AKT-002');

        // PDF satuan inline & unduh.
        $pdfSatuanInline = $this->assertBerkasPdf(
            $this->actingAs($this->pustakawan)->get(route('perpustakaan.eksemplar.label', $eksTi)),
            false,
        );
        $pdfSatuanUnduh = $this->assertBerkasPdf(
            $this->actingAs($this->pustakawan)->get(route('perpustakaan.eksemplar.label', ['eksemplar' => $eksTi, 'unduh' => 1])),
            true,
        );
        $teksSatuan = $this->teksPdf($pdfSatuanInline);
        $this->assertStringContainsString('INV-PHP-001', $teksSatuan);
        $this->assertStringContainsString('Pemrograman PHP', $teksSatuan);
        $this->assertStringContainsString('Modern', $teksSatuan);
        $this->assertStringContainsString('Rak TI-01', $teksSatuan);
        $this->assertStringNotContainsString('Rak: Rak TI-01', $teksSatuan);
        $this->assertSame($this->normalisasiPdf($teksSatuan), $this->normalisasiPdf($this->teksPdf($pdfSatuanUnduh)));

        // PDF batch filter rak hanya memuat eksemplar di rak tersebut.
        $teksRak = $this->teksPdf($this->assertBerkasPdf(
            $this->actingAs($this->pustakawan)->get(route('perpustakaan.label.pdf', ['lokasi_rak' => 'Rak EK-02'])),
        ));
        $this->assertStringContainsString('INV-AKT-002', $teksRak);
        $this->assertStringContainsString('Pengantar', $teksRak);
        $this->assertStringContainsString('Akuntansi', $teksRak);
        $this->assertStringContainsString('Rak EK-02', $teksRak);
        $this->assertStringNotContainsString('INV-PHP-001', $teksRak);

        // Pastikan tombol cepat tampil di buku/index, buku/show, dan katalog/show untuk petugas saja.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.buku.index'))
            ->assertOk()
            ->assertSee(route('perpustakaan.label.index'), false);

        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.buku.show', $bukuTi))
            ->assertOk()
            ->assertSee(route('perpustakaan.eksemplar.label', $eksTi), false);

        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.katalog.show', $bukuTi))
            ->assertOk()
            ->assertSee(route('perpustakaan.eksemplar.label', $eksTi), false);

        $this->actingAs($this->akunMhs1)
            ->get(route('perpustakaan.katalog.show', $bukuTi))
            ->assertOk()
            ->assertDontSee(route('perpustakaan.eksemplar.label', $eksTi), false);

        // Pastikan tombol cetak bukti tampil di daftar peminjaman dan pinjaman saya.
        $pinjam = app(PerpustakaanService::class)->pinjam($this->anggota1, $bukuTi, today(), $this->pustakawan, $eksTi);
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.peminjaman.index'))
            ->assertOk()
            ->assertSee(route('perpustakaan.peminjaman.bukti', ['peminjaman' => $pinjam, 'jenis' => 'pinjam']), false);

        $this->actingAs($this->akunMhs1)
            ->get(route('perpustakaan.pinjaman-saya.index'))
            ->assertOk()
            ->assertSee(route('perpustakaan.peminjaman.bukti', ['peminjaman' => $pinjam, 'jenis' => 'pinjam']), false);

        // Jangan biarkan variabel unused lint.
        $this->assertNotNull($eksEk->id);
    }

    public function test_dashboard_pustakawan_angka_akurat_dan_hanya_tampil_untuk_petugas(): void
    {
        $buku1 = $this->buatBuku(['judul' => 'Buku Koleksi 1', 'jumlah_salinan' => 2, 'salinan_tersedia' => 2]);
        $buku2 = $this->buatBuku(['judul' => 'Buku Koleksi 2', 'jumlah_salinan' => 1, 'salinan_tersedia' => 1]);
        $this->buatBuku(['judul' => 'Buku Koleksi 3', 'jumlah_salinan' => 2, 'salinan_tersedia' => 2]); // tanpa baris eksemplar

        $eks1a = EksemplarBuku::create(['buku_id' => $buku1->id, 'kode_inventaris' => 'INV-DASH-1A', 'status' => 'tersedia']);
        $eks1b = EksemplarBuku::create(['buku_id' => $buku1->id, 'kode_inventaris' => 'INV-DASH-1B', 'status' => 'tersedia']);
        $eks2a = EksemplarBuku::create(['buku_id' => $buku2->id, 'kode_inventaris' => 'INV-DASH-2A', 'status' => 'tersedia']);
        EksemplarBuku::create(['buku_id' => $buku1->id, 'kode_inventaris' => 'INV-DASH-1X', 'status' => 'dihentikan']);

        // 1 pinjaman aktif tepat waktu (eks1a), 1 terlambat (eks2a), 1 sudah kembali dengan denda belum lunas (eks1b).
        Peminjaman::create([
            'buku_id' => $buku1->id,
            'eksemplar_id' => $eks1a->id,
            'anggota_id' => $this->anggota1->id,
            'tanggal_pinjam' => today()->toDateString(),
            'jatuh_tempo' => today()->addDays(5)->toDateString(),
            'status' => 'dipinjam',
            'denda' => 0,
            'denda_dibayar' => 0,
        ]);
        $eks1a->update(['status' => 'dipinjam']);

        Peminjaman::create([
            'buku_id' => $buku2->id,
            'eksemplar_id' => $eks2a->id,
            'anggota_id' => $this->anggota2->id,
            'tanggal_pinjam' => today()->subDays(12)->toDateString(),
            'jatuh_tempo' => today()->subDays(5)->toDateString(),
            'status' => 'dipinjam',
            'denda' => 0,
            'denda_dibayar' => 0,
        ]);
        $eks2a->update(['status' => 'dipinjam']);

        Peminjaman::create([
            'buku_id' => $buku1->id,
            'eksemplar_id' => $eks1b->id,
            'anggota_id' => $this->anggotaDosen->id,
            'tanggal_pinjam' => today()->subDays(15)->toDateString(),
            'jatuh_tempo' => today()->subDays(8)->toDateString(),
            'tanggal_kembali' => today()->subDays(3)->toDateString(),
            'status' => 'dikembalikan',
            'denda' => 10000,
            'denda_dibayar' => 3000,
            'denda_dibebaskan' => false,
        ]);

        // Denda dibebaskan tidak boleh dihitung belum lunas.
        Peminjaman::create([
            'buku_id' => $buku1->id,
            'eksemplar_id' => $eks1b->id,
            'anggota_id' => $this->anggota1->id,
            'tanggal_pinjam' => today()->subDays(20)->toDateString(),
            'jatuh_tempo' => today()->subDays(13)->toDateString(),
            'tanggal_kembali' => today()->subDays(10)->toDateString(),
            'status' => 'dikembalikan',
            'denda' => 6000,
            'denda_dibayar' => 0,
            'denda_dibebaskan' => true,
        ]);

        // 2 reservasi menunggu, 1 tersedia (tidak dihitung menunggu).
        ReservasiPerpustakaan::create([
            'buku_id' => $buku2->id,
            'anggota_id' => $this->anggota1->id,
            'status' => 'menunggu',
            'tanggal_reservasi' => now(),
        ]);
        ReservasiPerpustakaan::create([
            'buku_id' => $buku2->id,
            'anggota_id' => $this->anggotaDosen->id,
            'status' => 'menunggu',
            'tanggal_reservasi' => now(),
        ]);
        ReservasiPerpustakaan::create([
            'buku_id' => $buku1->id,
            'anggota_id' => $this->anggota2->id,
            'status' => 'tersedia',
            'tanggal_reservasi' => now(),
        ]);

        // Ekspektasi: koleksi = 3, eksemplar_total = 3 aktif + 2 tanpa eksemplar = 5, tersedia = 1 + 2 = 3,
        // dipinjam = 2, terlambat = 1, reservasi_menunggu = 2, denda belum lunas = 1 kasus / Rp 7.000.
        foreach ([$this->pustakawan, $this->superAdmin, $this->adminAkademik] as $petugas) {
            $respons = $this->actingAs($petugas)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Ringkasan Perpustakaan')
                ->assertSee('Rp 7.000')
                ->assertSee(route('perpustakaan.label.index'), false)
                ->assertSee(route('perpustakaan.denda.index', ['status' => 'belum_lunas']), false);

            $widget = $respons->viewData('widgetPerpustakaan');
            $this->assertNotNull($widget);
            $this->assertSame(3, $widget['koleksi']);
            $this->assertSame(5, $widget['eksemplar_total']);
            $this->assertSame(3, $widget['eksemplar_tersedia']);
            $this->assertSame(2, $widget['dipinjam']);
            $this->assertSame(1, $widget['terlambat']);
            $this->assertSame(2, $widget['reservasi_menunggu']);
            $this->assertSame(1, $widget['denda_belum_lunas_jumlah']);
            $this->assertSame(7000.0, $widget['denda_belum_lunas_total']);
        }

        // Mahasiswa, dosen, dan admin_umum tidak melihat widget Ringkasan Perpustakaan.
        foreach ([$this->akunMhs1, $this->akunDosen, $this->adminUmum] as $nonPetugas) {
            $respons = $this->actingAs($nonPetugas)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertDontSee('Ringkasan Perpustakaan');

            $this->assertNull($respons->viewData('widgetPerpustakaan'));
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

    /**
     * Abaikan timestamp & ID acak Dompdf saat membandingkan konten PDF inline vs unduh.
     */
    private function normalisasiPdf(string $teks): string
    {
        return (string) preg_replace(
            [
                '/\/CreationDate\s*\([^)]*\)/',
                '/\/ModDate\s*\([^)]*\)/',
                '/\/ID\s*\[\s*<[^>]*>\s*<[^>]*>\s*\]/',
            ],
            [
                '/CreationDate (NORMAL)',
                '/ModDate (NORMAL)',
                '/ID [<0> <0>]',
            ],
            $teks,
        );
    }
}
