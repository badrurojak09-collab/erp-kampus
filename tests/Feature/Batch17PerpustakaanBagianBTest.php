<?php

namespace Tests\Feature;

use App\Models\AnggotaPerpustakaan;
use App\Models\EksemplarBuku;
use App\Models\NotifikasiPerpustakaan;
use App\Models\PembayaranDendaPerpustakaan;
use App\Models\Peminjaman;
use App\Models\PengaturanPerpustakaan;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\ReservasiPerpustakaan;
use App\Models\User;
use App\Services\PerpustakaanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\MembuatDataPenunjang;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch17PerpustakaanBagianBTest extends TestCase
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
        $this->superAdmin = $this->pengguna('super_admin');
        $this->adminAkademik = $this->pengguna('admin_akademik');
        $this->adminUmum = $this->pengguna('admin_umum');

        $mhs1 = $this->buatMahasiswa($this->prodi, ['nama' => 'Budi Santoso']);
        $mhs2 = $this->buatMahasiswa($this->prodi, ['nama' => 'Siti Aminah']);
        $dosen = $this->buatDosen($this->prodi, '0512345678');

        $this->akunMhs1 = $this->akunUntukMahasiswa($mhs1);
        $this->akunMhs2 = $this->akunUntukMahasiswa($mhs2);
        $this->akunDosen = $this->akunUntukDosen($dosen);

        $this->anggota1 = $this->buatAnggotaMahasiswa($mhs1);
        $this->anggota2 = $this->buatAnggotaMahasiswa($mhs2);
        $this->anggotaDosen = AnggotaPerpustakaan::create([
            'nomor_anggota' => 'AGT-DSN-001',
            'tipe' => 'dosen',
            'dosen_id' => $dosen->id,
            'aktif' => true,
            'status' => 'aktif',
            'tanggal_daftar' => now()->toDateString(),
        ]);

        $this->buatPengaturan([
            'denda_per_hari' => 2000,
            'maks_pinjam' => 3,
            'lama_pinjam_hari' => 7,
            'maks_perpanjangan' => 2,
            'denda_maksimal' => 10000,
            'blokir_denda_melebihi' => 15000,
            'blokir_terlambat_hari' => 10,
        ]);
    }

    public function test_akses_sirkulasi_reservasi_denda_per_role(): void
    {
        foreach ([$this->pustakawan, $this->superAdmin, $this->adminAkademik] as $pengelola) {
            $this->actingAs($pengelola)->get(route('perpustakaan.peminjaman.index'))->assertOk();
            $this->actingAs($pengelola)->get(route('perpustakaan.reservasi.index'))->assertOk();
            $this->actingAs($pengelola)->get(route('perpustakaan.denda.index'))->assertOk();
            $this->actingAs($pengelola)->get(route('perpustakaan.notifikasi.index'))->assertOk();
        }

        foreach ([$this->akunMhs1, $this->akunDosen, $this->adminUmum] as $terlarang) {
            $this->actingAs($terlarang)->get(route('perpustakaan.peminjaman.index'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('perpustakaan.reservasi.index'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('perpustakaan.denda.index'))->assertForbidden();
        }

        // Mahasiswa & dosen tetap boleh lihat katalog, pinjaman saya, notifikasi sendiri.
        foreach ([$this->akunMhs1, $this->akunDosen] as $anggotaAkun) {
            $this->actingAs($anggotaAkun)->get(route('perpustakaan.katalog.index'))->assertOk();
            $this->actingAs($anggotaAkun)->get(route('perpustakaan.pinjaman-saya.index'))->assertOk();
            $this->actingAs($anggotaAkun)->get(route('perpustakaan.notifikasi.index'))->assertOk();
        }
    }

    public function test_peminjaman_scan_eksemplar_mengubah_status_dan_pengembalian_kondisi(): void
    {
        $buku = $this->buatBuku([
            'judul' => 'Struktur Data Modern',
            'jumlah_salinan' => 2,
            'salinan_tersedia' => 2,
        ]);
        EksemplarBuku::buatOtomatis($buku, 2);
        $eksemplar1 = EksemplarBuku::where('buku_id', $buku->id)->orderBy('kode_inventaris')->firstOrFail();

        // Pinjam dengan scan kode_inventaris.
        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.peminjaman.store'), [
                'anggota_id' => $this->anggota1->id,
                'kode_inventaris' => $eksemplar1->kode_inventaris,
                'catatan' => 'Kondisi sampul baik',
            ])
            ->assertRedirect(route('perpustakaan.peminjaman.index'));

        $peminjaman = Peminjaman::firstOrFail();
        $this->assertSame($eksemplar1->id, $peminjaman->eksemplar_id);
        $this->assertSame($this->pustakawan->id, $peminjaman->diproses_oleh_id);
        $this->assertSame('dipinjam', $eksemplar1->fresh()->status);
        $this->assertSame(1, $buku->fresh()->salinan_tersedia);

        // Kembalikan kondisi baik -> eksemplar kembali tersedia.
        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.peminjaman.kembalikan', $peminjaman), [
                'kondisi_kembali' => 'baik',
            ])
            ->assertSessionHas('sukses');

        $this->assertSame('tersedia', $eksemplar1->fresh()->status);
        $this->assertSame(2, $buku->fresh()->salinan_tersedia);
        $this->assertSame($this->pustakawan->id, $peminjaman->fresh()->dikembalikan_oleh_id);

        // Pinjam lagi dan kembalikan kondisi rusak dengan catatan.
        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.peminjaman.store'), [
                'anggota_id' => $this->anggota2->id,
                'kode_inventaris' => $eksemplar1->kode_inventaris,
            ])
            ->assertRedirect(route('perpustakaan.peminjaman.index'));

        $peminjaman2 = Peminjaman::latest('id')->firstOrFail();
        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.peminjaman.kembalikan', $peminjaman2), [
                'kondisi_kembali' => 'rusak',
                'catatan' => 'Halaman 12 sobek',
            ])
            ->assertSessionHas('sukses');

        $eksemplar1->refresh();
        $this->assertSame('rusak', $eksemplar1->status);
        $this->assertSame('Halaman 12 sobek', $eksemplar1->catatan);
        $this->assertSame('rusak', $peminjaman2->fresh()->kondisi_kembali);
        $this->assertSame(1, $buku->fresh()->salinan_tersedia);
    }

    public function test_denda_per_hari_dibatasi_denda_maksimal(): void
    {
        $buku = $this->buatBuku(['jumlah_salinan' => 1, 'salinan_tersedia' => 1]);
        EksemplarBuku::buatOtomatis($buku, 1);
        $service = app(PerpustakaanService::class);

        // Denda 3 hari x Rp 2.000 = Rp 6.000 (di bawah maksimal Rp 10.000).
        $p1 = $service->pinjam($this->anggota1, $buku, now()->subDays(10), $this->pustakawan);
        $service->kembalikan($p1, now(), $this->pustakawan);
        $this->assertSame('6000.00', $p1->fresh()->denda);

        // Denda 20 hari x Rp 2.000 = Rp 40.000 -> dibatasi maksimal Rp 10.000.
        $p2 = $service->pinjam($this->anggota2, $buku, now()->subDays(27), $this->pustakawan);
        $service->kembalikan($p2, now(), $this->pustakawan);
        $this->assertSame('10000.00', $p2->fresh()->denda);

        // Pastikan notifikasi denda internal tercatat.
        $this->assertDatabaseHas('notifikasi_perpustakaan', [
            'anggota_id' => $this->anggota2->id,
            'jenis' => 'denda',
        ]);
    }

    public function test_pembayaran_denda_sebagian_dan_pembebasan_denda(): void
    {
        $buku = $this->buatBuku(['jumlah_salinan' => 2, 'salinan_tersedia' => 2]);
        $service = app(PerpustakaanService::class);

        $p1 = $service->pinjam($this->anggota1, $buku, now()->subDays(12), $this->pustakawan);
        $service->kembalikan($p1, now(), $this->pustakawan);
        $this->assertSame('10000.00', $p1->fresh()->denda);

        // Mahasiswa tidak boleh membayar/membebaskan denda sendiri.
        $this->actingAs($this->akunMhs1)
            ->post(route('perpustakaan.denda.bayar', $p1), ['jumlah' => 5000, 'metode' => 'tunai'])
            ->assertForbidden();
        $this->actingAs($this->akunMhs1)
            ->post(route('perpustakaan.denda.bebaskan', $p1), ['alasan' => 'Coba bebas sendiri'])
            ->assertForbidden();

        // Pembayaran sebagian 1: Rp 4.000.
        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.denda.bayar', $p1), [
                'jumlah' => 4000,
                'metode' => 'tunai',
                'catatan' => 'Cicilan pertama',
            ])
            ->assertSessionHas('sukses');

        $p1->refresh();
        $this->assertSame('4000.00', $p1->denda_dibayar);
        $this->assertSame(6000.0, $p1->sisa_denda);
        $this->assertSame('sebagian', $p1->status_denda);

        // Pembayaran sebagian 2: Rp 6.000 -> lunas.
        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.denda.bayar', $p1), [
                'jumlah' => 6000,
                'metode' => 'qris',
            ])
            ->assertSessionHas('sukses');

        $p1->refresh();
        $this->assertSame('10000.00', $p1->denda_dibayar);
        $this->assertSame(0.0, $p1->sisa_denda);
        $this->assertSame('lunas', $p1->status_denda);
        $this->assertSame(2, PembayaranDendaPerpustakaan::where('peminjaman_id', $p1->id)->count());

        // Pembebasan denda dengan alasan wajib.
        $p2 = $service->pinjam($this->anggota2, $buku, now()->subDays(12), $this->pustakawan);
        $service->kembalikan($p2, now(), $this->pustakawan);

        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.denda.bebaskan', $p2), ['alasan' => ''])
            ->assertSessionHasErrors('alasan');

        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.denda.bebaskan', $p2), ['alasan' => 'Kegiatan akademik resmi'])
            ->assertSessionHas('sukses');

        $p2->refresh();
        $this->assertTrue($p2->denda_dibebaskan);
        $this->assertSame('dibebaskan', $p2->status_denda);
        $this->assertSame(0.0, $p2->sisa_denda);
        $this->assertSame('Kegiatan akademik resmi', $p2->alasan_pembebasan_denda);
        $this->assertSame($this->pustakawan->id, $p2->denda_dibebaskan_oleh_id);
    }

    public function test_reservasi_fifo_notifikasi_dan_perpanjangan_ditolak_saat_ada_antrean(): void
    {
        $buku = $this->buatBuku(['judul' => 'Jaringan Komputer', 'jumlah_salinan' => 1, 'salinan_tersedia' => 1]);
        EksemplarBuku::buatOtomatis($buku, 1);
        $service = app(PerpustakaanService::class);

        $pinjaman = $service->pinjam($this->anggota1, $buku, now(), $this->pustakawan);

        // Perpanjangan berhasil saat belum ada antrean.
        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.peminjaman.perpanjang', $pinjaman))
            ->assertSessionHas('sukses');
        $this->assertSame(1, $pinjaman->fresh()->jumlah_perpanjangan);

        // Anggota 2 dan dosen antre reservasi FIFO.
        $this->actingAs($this->akunMhs2)
            ->post(route('perpustakaan.reservasi.store-saya'), ['buku_id' => $buku->id])
            ->assertSessionHas('sukses');
        $this->actingAs($this->akunDosen)
            ->post(route('perpustakaan.reservasi.store-saya'), ['buku_id' => $buku->id])
            ->assertSessionHas('sukses');

        $rsvPertama = ReservasiPerpustakaan::where('anggota_id', $this->anggota2->id)->firstOrFail();
        $rsvKedua = ReservasiPerpustakaan::where('anggota_id', $this->anggotaDosen->id)->firstOrFail();
        $this->assertSame(1, $rsvPertama->urutan_antrean);
        $this->assertSame(2, $rsvKedua->urutan_antrean);

        // Perpanjangan harus ditolak karena ada antrean reservasi.
        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.peminjaman.perpanjang', $pinjaman))
            ->assertSessionHasErrors('perpanjang');

        // Buku dikembalikan -> reservasi pertama otomatis "tersedia" + notifikasi internal.
        $service->kembalikan($pinjaman->fresh(), now(), $this->pustakawan);

        $this->assertSame('tersedia', $rsvPertama->fresh()->status);
        $this->assertSame('menunggu', $rsvKedua->fresh()->status);
        $this->assertDatabaseHas('notifikasi_perpustakaan', [
            'anggota_id' => $this->anggota2->id,
            'jenis' => 'reservasi_tersedia',
            'referensi_id' => $rsvPertama->id,
        ]);

        // Jika reservasi pertama dibatalkan, antrean kedua otomatis naik menjadi "tersedia".
        $this->actingAs($this->akunMhs2)
            ->post(route('perpustakaan.reservasi.batal-saya', $rsvPertama))
            ->assertSessionHas('sukses');

        $this->assertSame('batal', $rsvPertama->fresh()->status);
        $this->assertSame('tersedia', $rsvKedua->fresh()->status);
    }

    public function test_blokir_otomatis_dan_buka_blokir_pustakawan(): void
    {
        $buku1 = $this->buatBuku(['jumlah_salinan' => 2, 'salinan_tersedia' => 2]);
        $buku2 = $this->buatBuku(['jumlah_salinan' => 2, 'salinan_tersedia' => 2]);
        $buku3 = $this->buatBuku(['jumlah_salinan' => 2, 'salinan_tersedia' => 2]);
        $service = app(PerpustakaanService::class);

        // Skenario 1: denda belum lunas melebihi Rp 15.000 (2 x Rp 10.000 = Rp 20.000).
        $p1 = $service->pinjam($this->anggota1, $buku1, now()->subDays(20), $this->pustakawan);
        $service->kembalikan($p1, now(), $this->pustakawan);
        $p2 = $service->pinjam($this->anggota1, $buku2, now()->subDays(20), $this->pustakawan);
        $service->kembalikan($p2, now(), $this->pustakawan);

        $this->anggota1->refresh();
        $this->assertSame('blokir', $this->anggota1->status_efektif);
        $this->assertTrue($this->anggota1->diblokir_otomatis);

        // Peminjaman baru ditolak saat diblokir.
        $this->expectException(ValidationException::class);
        try {
            $service->pinjam($this->anggota1, $buku3, now(), $this->pustakawan);
        } finally {
            // Pustakawan membuka blokir -> anggota kembali aktif.
            $this->actingAs($this->pustakawan)
                ->post(route('perpustakaan.anggota.buka-blokir', $this->anggota1))
                ->assertSessionHas('sukses');
            $this->assertSame('aktif', $this->anggota1->fresh()->status_efektif);
            $this->assertFalse($this->anggota1->fresh()->diblokir_otomatis);
        }
    }

    public function test_blokir_otomatis_karena_terlambat_melebihi_batas_hari(): void
    {
        $buku = $this->buatBuku(['jumlah_salinan' => 2, 'salinan_tersedia' => 2]);
        $service = app(PerpustakaanService::class);

        $service->pinjam($this->anggota2, $buku, now()->subDays(25), $this->pustakawan);

        $hasil = $service->evaluasiBlokirAnggota($this->anggota2);
        $this->assertTrue($hasil);
        $this->assertSame('blokir', $this->anggota2->fresh()->status_efektif);
    }

    public function test_opac_publik_tanpa_login_dan_dengan_login_tanpa_tombol_admin(): void
    {
        $buku = $this->buatBuku([
            'judul' => 'Pemrograman Web Laravel',
            'pengarang' => 'Taylor Otwell',
            'lokasi_rak' => 'Rak W-02',
            'jumlah_salinan' => 2,
            'salinan_tersedia' => 2,
        ]);
        EksemplarBuku::buatOtomatis($buku, 2);

        // Tanpa login.
        auth()->logout();
        $this->get(route('opac.index'))
            ->assertOk()
            ->assertSee('Pemrograman Web Laravel');

        $this->get(route('opac.show', $buku))
            ->assertOk()
            ->assertSee('Pemrograman Web Laravel')
            ->assertSee('Rak W-02')
            ->assertSee(route('opac.index'))
            ->assertDontSee('Ubah Buku')
            ->assertDontSee('Tambah Eksemplar');

        // Dengan login mahasiswa.
        $this->actingAs($this->akunMhs1)
            ->get(route('opac.show', $buku))
            ->assertOk()
            ->assertSee('Pemrograman Web Laravel')
            ->assertDontSee('Ubah Buku')
            ->assertDontSee('Tambah Eksemplar');

        // Dengan login pustakawan di halaman admin katalog show tetap tampil kontrol admin.
        $this->actingAs($this->pustakawan)
            ->get(route('perpustakaan.katalog.show', $buku))
            ->assertOk()
            ->assertSee('Ubah Buku')
            ->assertSee('Tambah Eksemplar');
    }

    public function test_mahasiswa_hanya_melihat_pinjaman_reservasi_denda_dan_notifikasi_miliknya(): void
    {
        $buku = $this->buatBuku(['judul' => 'Buku Rahasia', 'jumlah_salinan' => 1, 'salinan_tersedia' => 1]);
        $service = app(PerpustakaanService::class);

        $service->pinjam($this->anggota1, $buku, now(), $this->pustakawan);
        $buku->refresh();
        $rsv2 = $service->buatReservasi($this->anggota2, $buku, $this->pustakawan);
        $notif2 = $service->kirimNotifikasi($this->anggota2, 'info', 'Notif Milik Siti', 'Pesan khusus untuk Siti.');

        // Budi tidak melihat reservasi atau notifikasi Siti.
        $this->actingAs($this->akunMhs1)
            ->get(route('perpustakaan.pinjaman-saya.index'))
            ->assertOk()
            ->assertSee('Buku Rahasia');

        $this->actingAs($this->akunMhs1)
            ->get(route('perpustakaan.notifikasi.index'))
            ->assertOk()
            ->assertDontSee('Notif Milik Siti');

        $this->actingAs($this->akunMhs1)
            ->post(route('perpustakaan.notifikasi.baca', $notif2))
            ->assertForbidden();

        $this->actingAs($this->akunMhs1)
            ->post(route('perpustakaan.reservasi.batal-saya', $rsv2))
            ->assertForbidden();

        // Siti bisa melihat dan menandai baca notifikasinya sendiri.
        $this->actingAs($this->akunMhs2)
            ->get(route('perpustakaan.notifikasi.index'))
            ->assertOk()
            ->assertSee('Notif Milik Siti');

        $this->actingAs($this->akunMhs2)
            ->post(route('perpustakaan.notifikasi.baca', $notif2))
            ->assertSessionHas('sukses');

        $this->assertNotNull($notif2->fresh()->dibaca_pada);
        $this->assertSame(0, NotifikasiPerpustakaan::where('anggota_id', $this->anggota2->id)->belumDibaca()->count());
    }

    public function test_pengaturan_sirkulasi_di_sistem_dan_migrasi_idempotent(): void
    {
        $this->actingAs($this->superAdmin)
            ->put(route('pengaturan-sistem.update'), [
                'nama_institusi' => 'Universitas Merdeka',
                'jenis_perguruan_tinggi' => 'universitas',
                'format_nim' => '{tahun}{kode_prodi}{urut}',
                'denda_perpustakaan' => 3000,
                'nama_perpustakaan' => 'Perpustakaan Merdeka',
                'nama_kepala_pustakawan' => 'Drs. Hendra Wijaya',
                'lama_pinjam_default' => 14,
                'maks_eksemplar_per_anggota' => 5,
                'maks_perpanjangan_perpustakaan' => 3,
                'denda_maksimal_perpustakaan' => 75000,
                'blokir_denda_melebihi' => 100000,
                'blokir_terlambat_hari' => 21,
            ])
            ->assertRedirect(route('pengaturan-sistem.edit'));

        $cfg = PengaturanSistem::aktif()->fresh()->perpustakaanConfig();
        $this->assertSame('Perpustakaan Merdeka', $cfg['nama_perpustakaan']);
        $this->assertSame(14, $cfg['lama_pinjam_default']);
        $this->assertSame(5, $cfg['maks_eksemplar_per_anggota']);
        $this->assertSame(3, $cfg['maks_perpanjangan_perpustakaan']);
        $this->assertSame(75000.0, $cfg['denda_maksimal_perpustakaan']);
        $this->assertSame(100000.0, $cfg['blokir_denda_melebihi']);
        $this->assertSame(21, $cfg['blokir_terlambat_hari']);

        $aktif = PengaturanPerpustakaan::aktif()->fresh();
        $this->assertSame(14, $aktif->lama_pinjam_hari);
        $this->assertSame(5, $aktif->maks_pinjam);
        $this->assertSame(3, $aktif->maks_perpanjangan_efektif);
        $this->assertSame(75000.0, $aktif->denda_maksimal_efektif);

        // Migrasi aman dijalankan ulang.
        $migrasi = require database_path('migrations/2027_01_05_000001_sirkulasi_perpustakaan.php');
        $migrasi->up();
        $this->assertTrue(true);
    }
}
