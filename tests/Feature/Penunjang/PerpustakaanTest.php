<?php

namespace Tests\Feature\Penunjang;

use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\Prodi;
use App\Models\User;
use App\Services\PerpustakaanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataPenunjang;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class PerpustakaanTest extends TestCase
{
    use MembuatDataPenunjang;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private User $pustakawan;

    private User $akunMahasiswa;

    private User $akunDosen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi('TI');
        $this->pustakawan = $this->pengguna('pustakawan');
        $mahasiswa = $this->buatMahasiswa($this->prodi, ['nama' => 'Andi Saputra']);
        $this->akunMahasiswa = $this->akunUntukMahasiswa($mahasiswa);
        $dosen = $this->buatDosen($this->prodi);
        $this->akunDosen = $this->akunUntukDosen($dosen);
        $this->buatPengaturan();
    }

    public function test_pustakawan_dapat_menambah_dan_mengubah_buku(): void
    {
        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.buku.store'), [
                'judul' => 'Basis Data Lanjut',
                'pengarang' => 'Fathansyah',
                'penerbit' => 'Informatika',
                'tahun' => 2020,
                'isbn' => '978-602-000-111-1',
                'kategori' => 'Informatika',
                'jumlah_salinan' => 4,
            ])
            ->assertRedirect(route('perpustakaan.buku.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('buku', [
            'judul' => 'Basis Data Lanjut',
            'jumlah_salinan' => 4,
            'salinan_tersedia' => 4,
        ]);

        $buku = Buku::firstOrFail();

        $this->actingAs($this->pustakawan)
            ->put(route('perpustakaan.buku.update', $buku), [
                'judul' => 'Basis Data Lanjut Edisi 2',
                'pengarang' => 'Fathansyah',
                'jumlah_salinan' => 6,
            ])
            ->assertRedirect(route('perpustakaan.buku.index'));

        $this->assertSame(6, $buku->fresh()->salinan_tersedia);
    }

    public function test_mahasiswa_dan_dosen_hanya_dapat_melihat_katalog(): void
    {
        $this->buatBuku(['judul' => 'Algoritma Dasar', 'pengarang' => 'Rinaldi Munir', 'isbn' => '978-111-222-333-4']);

        foreach ([$this->akunMahasiswa, $this->akunDosen] as $akun) {
            $this->actingAs($akun)->get(route('perpustakaan.katalog.index'))
                ->assertOk()
                ->assertSee('Algoritma Dasar');

            $this->actingAs($akun)->get(route('perpustakaan.buku.index'))->assertForbidden();
            $this->actingAs($akun)->get(route('perpustakaan.buku.create'))->assertForbidden();
            $this->actingAs($akun)->post(route('perpustakaan.buku.store'), ['judul' => 'Ilegal'])->assertForbidden();
        }

        $this->actingAs($this->akunMahasiswa)
            ->get(route('perpustakaan.katalog.index', ['q' => 'Rinaldi']))
            ->assertOk()
            ->assertSee('Algoritma Dasar');

        $this->actingAs($this->akunMahasiswa)
            ->get(route('perpustakaan.katalog.index', ['q' => '978-111-222-333-4']))
            ->assertOk()
            ->assertSee('Algoritma Dasar');

        $this->actingAs($this->akunMahasiswa)
            ->get(route('perpustakaan.katalog.index', ['q' => 'tidak-ada-judul-ini']))
            ->assertOk()
            ->assertDontSee('Algoritma Dasar');
    }

    public function test_peminjaman_mengurangi_stok_dan_pengembalian_mengembalikan_stok_dengan_denda(): void
    {
        $mahasiswa = $this->akunMahasiswa->mahasiswa;
        $anggota = $this->buatAnggotaMahasiswa($mahasiswa);
        $buku = $this->buatBuku(['jumlah_salinan' => 3, 'salinan_tersedia' => 3]);

        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.peminjaman.store'), [
                'anggota_id' => $anggota->id,
                'buku_id' => $buku->id,
            ])
            ->assertRedirect(route('perpustakaan.peminjaman.index'))
            ->assertSessionHas('sukses');

        $peminjaman = Peminjaman::firstOrFail();
        $this->assertSame(2, $buku->fresh()->salinan_tersedia);
        $this->assertSame(now()->addDays(7)->toDateString(), $peminjaman->jatuh_tempo->toDateString());

        $peminjaman->update(['jatuh_tempo' => now()->subDays(2)->toDateString()]);

        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.peminjaman.kembalikan', $peminjaman))
            ->assertSessionHas('sukses');

        $peminjaman->refresh();
        $this->assertSame('dikembalikan', $peminjaman->status);
        $this->assertSame(3, $buku->fresh()->salinan_tersedia);
        $this->assertSame('2000.00', $peminjaman->denda);
        $this->assertSame(now()->toDateString(), $peminjaman->tanggal_kembali->toDateString());
    }

    public function test_pengembalian_tepat_waktu_tanpa_denda(): void
    {
        $anggota = $this->buatAnggotaMahasiswa($this->akunMahasiswa->mahasiswa);
        $buku = $this->buatBuku();
        $service = app(PerpustakaanService::class);

        $peminjaman = $service->pinjam($anggota, $buku);
        $service->kembalikan($peminjaman);

        $this->assertSame('0.00', $peminjaman->fresh()->denda);
        $this->assertSame(3, $buku->fresh()->salinan_tersedia);
    }

    public function test_batas_pinjam_menolak_peminjaman_berikutnya(): void
    {
        $this->buatPengaturan(['maks_pinjam' => 2]);
        $anggota = $this->buatAnggotaMahasiswa($this->akunMahasiswa->mahasiswa);
        $buku1 = $this->buatBuku();
        $buku2 = $this->buatBuku();
        $buku3 = $this->buatBuku();
        $service = app(PerpustakaanService::class);

        $service->pinjam($anggota, $buku1);
        $service->pinjam($anggota, $buku2);

        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.peminjaman.store'), [
                'anggota_id' => $anggota->id,
                'buku_id' => $buku3->id,
            ])
            ->assertSessionHasErrors('pinjam');

        $this->assertSame(2, Peminjaman::count());
        $this->assertSame(3, $buku3->fresh()->salinan_tersedia);
    }

    public function test_stok_habis_menolak_peminjaman(): void
    {
        $mahasiswa2 = $this->buatMahasiswa($this->prodi);
        $anggota1 = $this->buatAnggotaMahasiswa($this->akunMahasiswa->mahasiswa);
        $anggota2 = $this->buatAnggotaMahasiswa($mahasiswa2);
        $buku = $this->buatBuku(['jumlah_salinan' => 1, 'salinan_tersedia' => 1]);
        $service = app(PerpustakaanService::class);

        $service->pinjam($anggota1, $buku);

        $this->actingAs($this->pustakawan)
            ->post(route('perpustakaan.peminjaman.store'), [
                'anggota_id' => $anggota2->id,
                'buku_id' => $buku->id,
            ])
            ->assertSessionHasErrors('pinjam');

        $this->assertSame(1, Peminjaman::count());
        $this->assertSame(0, $buku->fresh()->salinan_tersedia);
    }

    public function test_hanya_pustakawan_yang_dapat_memproses_peminjaman(): void
    {
        $anggota = $this->buatAnggotaMahasiswa($this->akunMahasiswa->mahasiswa);
        $buku = $this->buatBuku();
        $dosen = $this->buatDosen($this->prodi, '0501111111');
        $akunDosenLain = $this->akunUntukDosen($dosen);
        $adminUmum = $this->pengguna('admin_umum');

        foreach ([$this->akunMahasiswa, $akunDosenLain, $adminUmum] as $akun) {
            $this->actingAs($akun)
                ->get(route('perpustakaan.peminjaman.index'))
                ->assertForbidden();
            $this->actingAs($akun)
                ->post(route('perpustakaan.peminjaman.store'), [
                    'anggota_id' => $anggota->id,
                    'buku_id' => $buku->id,
                ])
                ->assertForbidden();
        }

        $superAdmin = $this->pengguna('super_admin');
        $this->actingAs($superAdmin)
            ->post(route('perpustakaan.peminjaman.store'), [
                'anggota_id' => $anggota->id,
                'buku_id' => $buku->id,
            ])
            ->assertSessionHas('sukses');

        $peminjaman = Peminjaman::firstOrFail();

        foreach ([$this->akunMahasiswa, $akunDosenLain] as $akun) {
            $this->actingAs($akun)
                ->post(route('perpustakaan.peminjaman.kembalikan', $peminjaman))
                ->assertForbidden();
        }

        $this->assertSame('dipinjam', $peminjaman->fresh()->status);
    }

    public function test_pengaturan_hanya_dapat_diubah_pustakawan(): void
    {
        $this->actingAs($this->pustakawan)
            ->put(route('perpustakaan.pengaturan.update'), [
                'denda_per_hari' => 2500,
                'maks_pinjam' => 4,
                'lama_pinjam_hari' => 10,
            ])
            ->assertRedirect(route('perpustakaan.pengaturan.edit'));

        $this->assertDatabaseHas('pengaturan_perpustakaan', [
            'denda_per_hari' => 2500,
            'maks_pinjam' => 4,
            'lama_pinjam_hari' => 10,
        ]);

        $this->actingAs($this->akunMahasiswa)
            ->put(route('perpustakaan.pengaturan.update'), [
                'denda_per_hari' => 0,
                'maks_pinjam' => 99,
                'lama_pinjam_hari' => 365,
            ])
            ->assertForbidden();
    }

    public function test_pinjaman_saya_hanya_menampilkan_pinjaman_milik_sendiri(): void
    {
        $mahasiswaLain = $this->buatMahasiswa($this->prodi, ['nama' => 'Rina Kartika']);
        $akunLain = $this->akunUntukMahasiswa($mahasiswaLain);
        $anggotaSaya = $this->buatAnggotaMahasiswa($this->akunMahasiswa->mahasiswa);
        $anggotaLain = $this->buatAnggotaMahasiswa($mahasiswaLain);
        $bukuSaya = $this->buatBuku(['judul' => 'Buku Milik Saya']);
        $bukuLain = $this->buatBuku(['judul' => 'Buku Milik Orang Lain']);
        $service = app(PerpustakaanService::class);

        $service->pinjam($anggotaSaya, $bukuSaya);
        $service->pinjam($anggotaLain, $bukuLain);

        $this->actingAs($this->akunMahasiswa)
            ->get(route('perpustakaan.pinjaman-saya.index'))
            ->assertOk()
            ->assertSee('Buku Milik Saya')
            ->assertDontSee('Buku Milik Orang Lain');

        $this->actingAs($akunLain)
            ->get(route('perpustakaan.pinjaman-saya.index'))
            ->assertOk()
            ->assertSee('Buku Milik Orang Lain')
            ->assertDontSee('Buku Milik Saya');
    }
}
