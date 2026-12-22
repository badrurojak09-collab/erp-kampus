<?php

namespace Tests\Feature;

use App\Models\AnggotaPerpustakaan;
use App\Models\Buku;
use App\Models\Dosen;
use App\Models\EksemplarBuku;
use App\Models\KategoriBuku;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Tests\MembuatDataPenunjang;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch17PerpustakaanBagianATest extends TestCase
{
    use MembuatDataPenunjang;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi('TI');
        $this->buatPengaturan();
    }

    public function test_akses_per_role_untuk_modul_perpustakaan(): void
    {
        foreach (['super_admin', 'admin_akademik', 'pustakawan'] as $peran) {
            $user = $this->pengguna($peran);
            $this->actingAs($user)->get(route('perpustakaan.buku.index'))->assertOk();
            $this->actingAs($user)->get(route('perpustakaan.kategori.index'))->assertOk();
            $this->actingAs($user)->get(route('perpustakaan.anggota.index'))->assertOk();
            $this->actingAs($user)->get(route('perpustakaan.buku.impor'))->assertOk();
        }

        $mahasiswa = $this->akunUntukMahasiswa($this->buatMahasiswa($this->prodi));
        $dosen = $this->akunUntukDosen($this->buatDosen($this->prodi));
        $adminUmum = $this->pengguna('admin_umum');

        foreach ([$mahasiswa, $dosen, $adminUmum] as $user) {
            $this->actingAs($user)->get(route('perpustakaan.buku.index'))->assertForbidden();
            $this->actingAs($user)->get(route('perpustakaan.kategori.index'))->assertForbidden();
            $this->actingAs($user)->get(route('perpustakaan.anggota.index'))->assertForbidden();
            $this->actingAs($user)->get(route('perpustakaan.buku.impor'))->assertForbidden();
            $this->actingAs($user)->get(route('perpustakaan.katalog.index'))->assertOk();
        }

        $this->actingAs($this->pengguna('admin_akademik'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Data Buku')
            ->assertSee('Kategori Buku')
            ->assertSee('Anggota Perpustakaan');
    }

    public function test_crud_kategori_buku_dan_cegah_hapus_bila_dipakai(): void
    {
        $pustakawan = $this->pengguna('pustakawan');

        $this->actingAs($pustakawan)
            ->post(route('perpustakaan.kategori.store'), [
                'kode' => '005.133',
                'nama' => 'Pemrograman',
                'deskripsi' => 'Bahasa pemrograman modern',
            ])
            ->assertRedirect(route('perpustakaan.kategori.index'));

        $kat = KategoriBuku::firstOrFail();

        $this->actingAs($pustakawan)
            ->put(route('perpustakaan.kategori.update', $kat), [
                'kode' => '005.1',
                'nama' => 'Pemrograman Komputer',
                'deskripsi' => 'Pemrograman umum',
            ])
            ->assertRedirect(route('perpustakaan.kategori.index'));

        $this->assertDatabaseHas('kategori_buku', ['id' => $kat->id, 'kode' => '005.1', 'nama' => 'Pemrograman Komputer']);

        $this->buatBuku(['kategori_buku_id' => $kat->id, 'kategori' => $kat->nama]);

        $this->actingAs($pustakawan)
            ->delete(route('perpustakaan.kategori.destroy', $kat))
            ->assertRedirect(route('perpustakaan.kategori.index'))
            ->assertSessionHas('gagal');

        $this->assertDatabaseHas('kategori_buku', ['id' => $kat->id]);
    }

    public function test_crud_buku_dengan_cover_dan_eksemplar_otomatis(): void
    {
        Storage::fake('unggahan');
        $pustakawan = $this->pengguna('pustakawan');
        $kat = KategoriBuku::create(['kode' => '005', 'nama' => 'Informatika']);
        $cover = UploadedFile::fake()->image('cover-laravel.jpg', 300, 420);

        $this->actingAs($pustakawan)
            ->post(route('perpustakaan.buku.store'), [
                'judul' => 'Laravel 13 Praktis',
                'pengarang' => 'Andi Wijaya',
                'penerbit' => 'Pustaka Kode',
                'tahun' => 2026,
                'isbn' => '978-623-111-222-3',
                'edisi' => 'Edisi 1',
                'bahasa' => 'Indonesia',
                'kategori_buku_id' => $kat->id,
                'lokasi_rak' => 'Rak A-09',
                'jumlah_salinan' => 3,
                'sinopsis' => 'Buku panduan Laravel 13.',
                'cover' => $cover,
            ])
            ->assertRedirect(route('perpustakaan.buku.index'))
            ->assertSessionHas('sukses');

        $buku = Buku::firstOrFail();
        $this->assertSame('Edisi 1', $buku->edisi);
        $this->assertSame('Rak A-09', $buku->lokasi_rak);
        $this->assertSame('Informatika', $buku->kategori);
        $this->assertNotNull($buku->cover);
        $this->assertStringStartsWith('perpustakaan/', $buku->cover);
        Storage::disk('unggahan')->assertExists($buku->cover);
        $this->assertSame(3, $buku->eksemplar()->count());

        // Tolak cover lebih dari 2 MB.
        $coverBesar = UploadedFile::fake()->create('besar.jpg', 2500, 'image/jpeg');
        $this->actingAs($pustakawan)
            ->post(route('perpustakaan.buku.store'), [
                'judul' => 'Buku Cover Besar',
                'pengarang' => 'Pengarang Uji',
                'jumlah_salinan' => 1,
                'cover' => $coverBesar,
            ])
            ->assertSessionHasErrors('cover');

        // Tambah, ubah status, dan hapus eksemplar.
        $this->actingAs($pustakawan)
            ->post(route('perpustakaan.eksemplar.store', $buku), [
                'kode_inventaris' => 'INV-KHUSUS-001',
                'status' => 'tersedia',
                'lokasi_rak' => 'Rak B-02',
            ])
            ->assertRedirect(route('perpustakaan.buku.show', $buku));

        $eks = EksemplarBuku::where('kode_inventaris', 'INV-KHUSUS-001')->firstOrFail();
        $this->assertSame(4, $buku->fresh()->jumlah_salinan);
        $this->assertSame(4, $buku->fresh()->salinan_tersedia);

        $this->actingAs($pustakawan)
            ->put(route('perpustakaan.eksemplar.update', $eks), [
                'kode_inventaris' => 'INV-KHUSUS-001',
                'status' => 'rusak',
                'lokasi_rak' => 'Rak B-02',
            ])
            ->assertRedirect(route('perpustakaan.buku.show', $buku));

        $this->assertSame(4, $buku->fresh()->jumlah_salinan);
        $this->assertSame(3, $buku->fresh()->salinan_tersedia);

        $this->actingAs($pustakawan)
            ->put(route('perpustakaan.eksemplar.update', $eks), [
                'kode_inventaris' => 'INV-KHUSUS-001',
                'status' => 'dihentikan',
            ]);
        $this->assertSame(3, $buku->fresh()->jumlah_salinan);

        $this->actingAs($pustakawan)
            ->put(route('perpustakaan.eksemplar.update', $eks), [
                'kode_inventaris' => 'INV-KHUSUS-001',
                'status' => 'dipinjam',
            ]);

        $this->actingAs($pustakawan)
            ->delete(route('perpustakaan.eksemplar.destroy', $eks))
            ->assertSessionHas('gagal');

        $this->actingAs($pustakawan)
            ->put(route('perpustakaan.eksemplar.update', $eks), [
                'kode_inventaris' => 'INV-KHUSUS-001',
                'status' => 'hilang',
            ]);

        $this->actingAs($pustakawan)
            ->delete(route('perpustakaan.eksemplar.destroy', $eks))
            ->assertSessionHas('sukses');

        $this->assertDatabaseMissing('eksemplar_buku', ['id' => $eks->id]);
    }

    public function test_import_export_buku_xlsx_dan_csv_dengan_openspout(): void
    {
        $pustakawan = $this->pengguna('pustakawan');
        $this->buatBuku([
            'judul' => 'Ekonomi Pembangunan',
            'pengarang' => 'Todaro',
            'isbn' => '978-602-999-001-1',
            'kategori' => 'Ekonomi',
        ]);

        // Ekspor XLSX dan CSV + Templat
        $xlsxResp = $this->actingAs($pustakawan)->get(route('perpustakaan.buku.ekspor.xlsx'))->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $xlsxResp->headers->get('Content-Type'));
        $xlsxPath = $xlsxResp->getFile()->getPathname();
        $reader = new XlsxReader;
        $reader->open($xlsxPath);
        $jumlahBaris = 0;
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $jumlahBaris++;
            }
            break;
        }
        $reader->close();
        $this->assertSame(2, $jumlahBaris);

        $csvResp = $this->actingAs($pustakawan)->get(route('perpustakaan.buku.ekspor.csv'))->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResp->headers->get('Content-Type'));
        $this->assertStringContainsString('Ekonomi Pembangunan', (string) file_get_contents($csvResp->getFile()->getPathname()));

        $this->actingAs($pustakawan)->get(route('perpustakaan.buku.templat.xlsx'))->assertOk();
        $this->actingAs($pustakawan)->get(route('perpustakaan.buku.templat.csv'))->assertOk();

        // Impor CSV (1 buku baru + 1 update berdasarkan ISBN + 1 gagal tanpa pengarang)
        $isiCsv = implode("\n", [
            'judul;pengarang;penerbit;tahun;isbn;edisi;bahasa;kode_kategori;kategori;lokasi_rak;jumlah_salinan;sinopsis',
            'Struktur Data;Sjukani;Mitra Wacana;2023;978-623-555-001-1;Edisi 2;Indonesia;005.7;Struktur Data;Rak A-12;2;Struktur data dasar.',
            'Ekonomi Pembangunan Edisi Revisi;Todaro;Erlangga;2024;978-602-999-001-1;Edisi 12;Indonesia;330;Ekonomi;Rak D-05;2;Update ISBN.',
            'Buku Tanpa Pengarang;;Penerbit;2024;978-623-555-999-9;;;;;;;',
        ]);
        $fileCsv = UploadedFile::fake()->createWithContent('buku.csv', $isiCsv);

        $this->actingAs($pustakawan)
            ->post(route('perpustakaan.buku.impor.proses'), ['berkas' => $fileCsv])
            ->assertRedirect(route('perpustakaan.buku.impor'))
            ->assertSessionHas('sukses')
            ->assertSessionHas('galat_impor');

        $bukuBaru = Buku::where('isbn', '978-623-555-001-1')->firstOrFail();
        $this->assertSame('Struktur Data', $bukuBaru->judul);
        $this->assertSame(2, $bukuBaru->eksemplar()->count());
        $this->assertDatabaseHas('kategori_buku', ['kode' => '005.7', 'nama' => 'Struktur Data']);
        $this->assertDatabaseHas('buku', ['isbn' => '978-602-999-001-1', 'judul' => 'Ekonomi Pembangunan Edisi Revisi']);

        // Impor XLSX
        $tmpXlsx = tempnam(sys_get_temp_dir(), 'imp-').'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($tmpXlsx);
        $writer->addRow(Row::fromValues(['judul', 'pengarang', 'isbn', 'jumlah_salinan', 'kategori']));
        $writer->addRow(Row::fromValues(['Fisika Dasar', 'Halliday', '978-623-777-001-1', 2, 'Fisika']));
        $writer->close();

        $fileXlsx = new UploadedFile($tmpXlsx, 'buku.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $this->actingAs($pustakawan)
            ->post(route('perpustakaan.buku.impor.proses'), ['berkas' => $fileXlsx])
            ->assertRedirect(route('perpustakaan.buku.impor'))
            ->assertSessionHas('sukses');

        @unlink($tmpXlsx);

        $bukuXlsx = Buku::where('isbn', '978-623-777-001-1')->firstOrFail();
        $this->assertSame('Fisika Dasar', $bukuXlsx->judul);
        $this->assertSame(2, $bukuXlsx->eksemplar()->count());
    }

    public function test_dosen_otomatis_terdaftar_dan_edit_anggota_serta_cetak_kartu_pdf(): void
    {
        $admin = $this->pengguna('admin_akademik');

        // Buat dosen lewat controller -> otomatis jadi anggota perpustakaan.
        $this->actingAs($admin)
            ->post(route('dosen.store'), [
                'nidn' => '0599990001',
                'nama' => 'Dr. Budi Santoso',
                'prodi_id' => $this->prodi->id,
                'jabatan_akademik' => 'Lektor',
                'pendidikan_terakhir' => 'S3',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('dosen.index'));

        $dosen = Dosen::where('nidn', '0599990001')->firstOrFail();
        $anggota = AnggotaPerpustakaan::where('tipe', 'dosen')->where('dosen_id', $dosen->id)->firstOrFail();
        $this->assertSame('aktif', $anggota->status);
        $this->assertNotNull($anggota->masa_berlaku);

        // Sinkron dosen aktif lama.
        $dosenLama = $this->buatDosen($this->prodi, '0599990002');
        $this->assertDatabaseMissing('anggota_perpustakaan', ['dosen_id' => $dosenLama->id]);

        $this->actingAs($this->pengguna('pustakawan'))
            ->post(route('perpustakaan.anggota.sinkron'), ['mode' => 'dosen'])
            ->assertRedirect(route('perpustakaan.anggota.index'));

        $this->assertDatabaseHas('anggota_perpustakaan', ['tipe' => 'dosen', 'dosen_id' => $dosenLama->id]);

        // Edit status anggota ke blokir.
        $this->actingAs($this->pengguna('pustakawan'))
            ->put(route('perpustakaan.anggota.update', $anggota), [
                'tanggal_daftar' => $anggota->tanggal_daftar->format('Y-m-d'),
                'masa_berlaku' => now()->addYear()->format('Y-m-d'),
                'status' => 'blokir',
                'catatan' => 'Kartu hilang sementara',
            ])
            ->assertRedirect(route('perpustakaan.anggota.index'));

        $anggota->refresh();
        $this->assertSame('blokir', $anggota->status);
        $this->assertFalse($anggota->aktif);

        // Cetak kartu anggota PDF oleh pustakawan.
        $pdfResp = $this->actingAs($this->pengguna('pustakawan'))
            ->get(route('perpustakaan.anggota.kartu', $anggota))
            ->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $pdfResp->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', (string) $pdfResp->getContent());
        $this->assertStringContainsString('inline;', (string) $pdfResp->headers->get('Content-Disposition'));

        // Mode unduh menghasilkan attachment.
        $unduhResp = $this->actingAs($this->pengguna('pustakawan'))
            ->get(route('perpustakaan.anggota.kartu', ['anggota' => $anggota, 'unduh' => 1]))
            ->assertOk();
        $this->assertStringContainsString('attachment;', (string) $unduhResp->headers->get('Content-Disposition'));
    }

    public function test_mahasiswa_hanya_bisa_cetak_kartu_miliknya_sendiri_dan_opac_publik(): void
    {
        $mhs1 = $this->buatMahasiswa($this->prodi, ['nama' => 'Siti Aminah']);
        $mhs2 = $this->buatMahasiswa($this->prodi, ['nama' => 'Agus Salim']);
        $akun1 = $this->akunUntukMahasiswa($mhs1);
        $anggota1 = $this->buatAnggotaMahasiswa($mhs1);
        $anggota2 = $this->buatAnggotaMahasiswa($mhs2);

        // Kartu sendiri OK (baik lewat kartu-saya maupun route anggota/{id}/kartu).
        $this->actingAs($akun1)->get(route('perpustakaan.kartu-saya'))->assertOk();
        $this->actingAs($akun1)->get(route('perpustakaan.anggota.kartu', $anggota1))->assertOk();

        // Kartu orang lain -> 403.
        $this->actingAs($akun1)->get(route('perpustakaan.anggota.kartu', $anggota2))->assertForbidden();

        // Pinjaman saya menampilkan nomor anggota & tombol cetak kartu.
        $this->actingAs($akun1)
            ->get(route('perpustakaan.pinjaman-saya.index'))
            ->assertOk()
            ->assertSee($anggota1->nomor_anggota)
            ->assertSee('Cetak Kartu Anggota');

        // OPAC publik tanpa login.
        auth()->logout();
        $kat = KategoriBuku::create(['kode' => '658', 'nama' => 'Manajemen']);
        $bukuTersedia = $this->buatBuku([
            'judul' => 'Manajemen Strategis',
            'pengarang' => 'Fred David',
            'isbn' => '978-000-888-111-1',
            'kategori_buku_id' => $kat->id,
            'kategori' => 'Manajemen',
            'lokasi_rak' => 'Rak M-01',
            'jumlah_salinan' => 2,
            'salinan_tersedia' => 2,
        ]);
        EksemplarBuku::buatOtomatis($bukuTersedia, 2);

        $bukuHabis = $this->buatBuku([
            'judul' => 'Kalkulus Langka',
            'pengarang' => 'Purcell',
            'jumlah_salinan' => 1,
            'salinan_tersedia' => 0,
        ]);

        $this->get(route('opac.index'))
            ->assertOk()
            ->assertSee('Manajemen Strategis')
            ->assertSee('Kalkulus Langka');

        $this->get(route('opac.index', ['q' => 'Fred David', 'kategori' => $kat->id, 'ketersediaan' => 'tersedia']))
            ->assertOk()
            ->assertSee('Manajemen Strategis')
            ->assertDontSee('Kalkulus Langka');

        $this->get(route('opac.index', ['ketersediaan' => 'habis']))
            ->assertOk()
            ->assertSee('Kalkulus Langka')
            ->assertDontSee('Manajemen Strategis');

        $this->get(route('opac.show', $bukuTersedia))
            ->assertOk()
            ->assertSee('Manajemen Strategis')
            ->assertSee('Rak M-01')
            ->assertSee('INV-');
    }

    public function test_pengaturan_perpustakaan_di_pengaturan_sistem_dan_migrasi_idempotent(): void
    {
        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->put(route('pengaturan-sistem.update'), [
                'nama_institusi' => 'Universitas Nusantara',
                'jenis_perguruan_tinggi' => 'universitas',
                'format_nim' => '{tahun}{kode_prodi}{urut}',
                'denda_perpustakaan' => 1500,
                'nama_perpustakaan' => 'UPT Perpustakaan Pusat',
                'nama_kepala_pustakawan' => 'Dr. Ratna Dewi, M.Hum.',
            ])
            ->assertRedirect(route('pengaturan-sistem.edit'));

        $config = PengaturanSistem::aktif()->fresh()->perpustakaanConfig();
        $this->assertSame('UPT Perpustakaan Pusat', $config['nama_perpustakaan']);
        $this->assertSame('Dr. Ratna Dewi, M.Hum.', $config['nama_kepala_pustakawan']);

        // Migrasi aman dijalankan ulang.
        $migrasi = require database_path('migrations/2027_01_04_000001_modul_perpustakaan.php');
        $migrasi->up();
        $this->assertTrue(true);
    }
}
