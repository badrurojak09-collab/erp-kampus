<?php

namespace Tests\Feature;

use App\Models\BkdKegiatan;
use App\Models\Dosen;
use App\Models\Jabatan;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\RiwayatJabatan;
use App\Models\Skripsi;
use App\Models\SkripsiBimbingan;
use App\Models\TahunAkademik;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\BkdService;
use App\Support\MenuNavigasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Reader\CSV\Options as CsvReaderOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\MembuatDataSdm;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch18PengajarBagianCTest extends TestCase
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

    private User $superAdmin;

    private User $adminAkademik;

    private User $adminSdm;

    private User $operatorTi;

    private User $akunDosenA;

    private User $akunDosenB;

    private User $akunMahasiswa;

    private BkdKegiatan $kegiatanA1;

    private BkdKegiatan $kegiatanB1;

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

        $this->superAdmin = $this->pengguna('super_admin');
        $this->adminAkademik = $this->pengguna('admin_akademik');
        $this->adminSdm = $this->pengguna('admin_sdm');
        $this->operatorTi = $this->pengguna('operator_prodi');
        $this->operatorTi->update(['prodi_id' => $this->prodiTi->id]);

        $this->akunDosenA = $this->akunUntukDosen($this->dosenA);
        $this->akunDosenB = $this->akunUntukDosen($this->dosenB);

        $mhs1 = $this->buatMahasiswa($this->prodiTi, ['nama' => 'Budi Santoso']);
        $mhs2 = $this->buatMahasiswa($this->prodiTi, ['nama' => 'Citra Dewi']);
        $this->akunMahasiswa = $this->akunUntukMahasiswa($mhs1);
        $mhs2->update(['user_id' => $this->pengguna('mahasiswa')->id]);

        // Pengajaran: A punya 2 kelas TA aktif (3 + 4 SKS) dan 1 kelas TA lama (2 SKS); B punya 1 kelas (3 SKS).
        $mk1 = $this->buatMataKuliah($this->prodiTi, ['kode' => 'TI101', 'nama' => 'Algoritma Pemrograman', 'sks' => 3]);
        $mk2 = $this->buatMataKuliah($this->prodiTi, ['kode' => 'TI102', 'nama' => 'Struktur Data', 'sks' => 4]);
        $mk3 = $this->buatMataKuliah($this->prodiSi, ['kode' => 'SI201', 'nama' => 'Sistem Informasi Manajemen', 'sks' => 3]);
        $mkLama = $this->buatMataKuliah($this->prodiTi, ['kode' => 'TI100', 'nama' => 'Pengantar TI', 'sks' => 2]);

        $this->buatKelas($mk1, $this->taAktif, $this->dosenA, ['kode_kelas' => 'A']);
        $this->buatKelas($mk2, $this->taAktif, $this->dosenA, ['kode_kelas' => 'B']);
        $this->buatKelas($mk3, $this->taAktif, $this->dosenB, ['kode_kelas' => 'A']);
        $this->buatKelas($mkLama, $this->taLama, $this->dosenA, ['kode_kelas' => 'A']);

        // Bimbingan: dosenA pembimbing1 Skripsi1 (aktif) dengan 1 sesi disetujui.
        $skripsi1 = Skripsi::create([
            'mahasiswa_id' => $mhs1->id,
            'tahun_akademik_id' => $this->taAktif->id,
            'judul' => 'Sistem Parkir Cerdas Berbasis IoT',
            'dosen_pembimbing1_id' => $this->dosenA->id,
            'dosen_pembimbing2_id' => $this->dosenB->id,
            'status' => 'bimbingan',
        ]);
        SkripsiBimbingan::create([
            'skripsi_id' => $skripsi1->id,
            'dosen_id' => $this->dosenA->id,
            'tanggal' => '2026-11-01',
            'bab_topik' => 'Bab 1',
            'status' => 'disetujui',
        ]);
        SkripsiBimbingan::create([
            'skripsi_id' => $skripsi1->id,
            'dosen_id' => $this->dosenA->id,
            'tanggal' => '2026-11-08',
            'bab_topik' => 'Bab 2',
            'status' => 'menunggu',
        ]);

        // Penguji: dosenA penguji1 Skripsi2 yang sudah sidang.
        Skripsi::create([
            'mahasiswa_id' => $mhs2->id,
            'tahun_akademik_id' => $this->taAktif->id,
            'judul' => 'Analisis Keamanan Jaringan Kampus',
            'dosen_pembimbing1_id' => $this->dosenB->id,
            'dosen_penguji1_id' => $this->dosenA->id,
            'status' => 'selesai',
            'tanggal_sidang' => '2026-12-10',
            'nilai_akhir' => 88.50,
            'nilai_huruf' => 'A',
        ]);

        // Tugas tambahan: dosenA punya pegawai, unit kerja, dan riwayat jabatan.
        $unitTi = UnitKerja::create([
            'kode' => 'UNIT-TI',
            'nama' => 'Bagian Akademik TI',
            'jenis' => 'prodi',
            'prodi_id' => $this->prodiTi->id,
            'fakultas_id' => $this->prodiTi->fakultas_id,
        ]);
        $jabatanKetua = Jabatan::firstOrCreate(['nama' => 'Ketua Program Studi'], ['keterangan' => 'Struktural']);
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

        // Kegiatan BKD manual: A total 8 SKS (4 penelitian + 3 pengabdian + 1 penunjang).
        $this->kegiatanA1 = $this->buatKegiatan($this->dosenA, $this->taAktif, [
            'jenis' => 'penelitian',
            'judul' => 'Penelitian Model Prediksi Akademik',
            'peran' => 'Ketua',
            'jumlah_sks' => 2.5,
            'keterangan' => 'Hibah internal',
        ]);
        $this->buatKegiatan($this->dosenA, $this->taAktif, [
            'jenis' => 'penelitian',
            'judul' => 'Publikasi Jurnal Terakreditasi',
            'peran' => 'Anggota',
            'jumlah_sks' => 1.5,
        ]);
        $this->buatKegiatan($this->dosenA, $this->taAktif, [
            'jenis' => 'pengabdian',
            'judul' => 'Pelatihan Guru Sekolah',
            'peran' => 'Ketua',
            'jumlah_sks' => 3,
        ]);
        $this->buatKegiatan($this->dosenA, $this->taAktif, [
            'jenis' => 'penunjang',
            'judul' => 'Anggota Senat Akademik',
            'peran' => 'Anggota',
            'jumlah_sks' => 1,
        ]);
        // Kegiatan terhapus tidak boleh ikut dihitung.
        $terhapus = $this->buatKegiatan($this->dosenA, $this->taAktif, [
            'jenis' => 'penelitian',
            'judul' => 'Kegiatan Dihapus',
            'peran' => 'Ketua',
            'jumlah_sks' => 5,
        ]);
        $terhapus->delete();

        $this->kegiatanB1 = $this->buatKegiatan($this->dosenB, $this->taAktif, [
            'jenis' => 'pengabdian',
            'judul' => 'Pengabdian Masyarakat Desa Digital',
            'peran' => 'Ketua',
            'jumlah_sks' => 2,
        ]);
    }

    public function test_skema_model_dan_relasi_bkd(): void
    {
        $this->assertTrue(Schema::hasTable('bkd_kegiatan'));
        $this->assertTrue(Schema::hasColumns('bkd_kegiatan', [
            'dosen_id', 'tahun_akademik_id', 'jenis', 'judul', 'peran', 'keterangan', 'jumlah_sks', 'file_bukti', 'deleted_at',
        ]));

        $this->assertSame($this->dosenA->id, $this->kegiatanA1->dosen->id);
        $this->assertSame($this->taAktif->id, $this->kegiatanA1->tahunAkademik->id);
        $this->assertSame('Penelitian', $this->kegiatanA1->label_jenis);
        $this->assertSame('2.50', $this->kegiatanA1->jumlah_sks);

        $this->kegiatanA1->delete();
        $this->assertSoftDeleted('bkd_kegiatan', ['id' => $this->kegiatanA1->id]);
    }

    public function test_akses_per_peran_dan_menu_bkd(): void
    {
        foreach ([
            'bkd.lembar', 'bkd.lembar.cetak', 'bkd.lembar.pdf',
            'bkd.rekap', 'bkd.rekap.xlsx', 'bkd.rekap.csv', 'bkd.rekap.pdf',
            'bkd-kegiatan.index', 'bkd-kegiatan.create',
        ] as $rute) {
            $this->get(route($rute))->assertRedirect(route('login'));
        }

        foreach ([$this->superAdmin, $this->adminAkademik, $this->adminSdm, $this->operatorTi] as $pengguna) {
            $this->actingAs($pengguna)->get(route('bkd.lembar'))->assertOk();
            $this->actingAs($pengguna)->get(route('bkd.rekap'))->assertOk();
            $this->actingAs($pengguna)->get(route('bkd-kegiatan.index'))->assertOk();

            $labels = $this->kumpulkanLabelMenu($pengguna);
            $this->assertContains('Lembar BKD', $labels);
            $this->assertContains('Kegiatan BKD', $labels);
            $this->assertContains('Rekap BKD', $labels);
        }

        foreach ([$this->akunDosenA, $this->akunDosenB] as $dosen) {
            $this->actingAs($dosen)->get(route('bkd.lembar'))->assertOk();
            $this->actingAs($dosen)->get(route('bkd.rekap'))->assertOk();
            $this->actingAs($dosen)->get(route('bkd-kegiatan.index'))->assertOk();

            $labels = $this->kumpulkanLabelMenu($dosen);
            $this->assertContains('Lembar BKD', $labels);
            $this->assertContains('Kegiatan BKD', $labels);
            $this->assertContains('Rekap BKD', $labels);
        }

        foreach ([$this->akunMahasiswa, $this->pengguna('admin_keuangan'), $this->pengguna('pustakawan'), $this->pengguna('admin_umum')] as $terlarang) {
            $this->actingAs($terlarang)->get(route('bkd.lembar'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('bkd.lembar.pdf'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('bkd.rekap'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('bkd-kegiatan.index'))->assertForbidden();
            $this->actingAs($terlarang)->post(route('bkd-kegiatan.store'), [])->assertForbidden();

            $labels = $this->kumpulkanLabelMenu($terlarang);
            $this->assertNotContains('Lembar BKD', $labels);
            $this->assertNotContains('Kegiatan BKD', $labels);
            $this->assertNotContains('Rekap BKD', $labels);
        }
    }

    public function test_crud_kegiatan_bkd_untuk_dosen_terkunci_ke_dosen_sendiri(): void
    {
        Storage::fake('unggahan');

        $this->actingAs($this->akunDosenA)->get(route('bkd-kegiatan.create'))->assertOk();

        $this->actingAs($this->akunDosenA)
            ->post(route('bkd-kegiatan.store'), [
                'dosen_id' => $this->dosenB->id, // mencoba menulis untuk dosen lain
                'tahun_akademik_id' => $this->taAktif->id,
                'jenis' => 'penelitian',
                'judul' => 'Kegiatan Baru Dosen A',
                'peran' => 'Ketua',
                'keterangan' => 'Keterangan uji',
                'jumlah_sks' => 2.75,
                'file_bukti' => UploadedFile::fake()->create('bukti.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('bkd-kegiatan.index', ['dosen_id' => $this->dosenA->id]))
            ->assertSessionHas('sukses');

        $baru = BkdKegiatan::where('judul', 'Kegiatan Baru Dosen A')->firstOrFail();
        $this->assertSame($this->dosenA->id, $baru->dosen_id);
        $this->assertSame('2.75', $baru->jumlah_sks);
        $this->assertStringStartsWith('bkd/', (string) $baru->file_bukti);
        Storage::disk('unggahan')->assertExists($baru->file_bukti);

        // Validasi: jenis tidak dikenal dan file berbahaya ditolak.
        $this->actingAs($this->akunDosenA)
            ->post(route('bkd-kegiatan.store'), [
                'tahun_akademik_id' => $this->taAktif->id,
                'jenis' => 'hiburan',
                'judul' => 'Tidak Valid',
                'peran' => 'Ketua',
                'jumlah_sks' => 1,
                'file_bukti' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream'),
            ])
            ->assertSessionHasErrors(['jenis', 'file_bukti']);
        $this->assertDatabaseMissing('bkd_kegiatan', ['judul' => 'Tidak Valid']);

        // Ubah: tetap terkunci ke dosen sendiri walau dosen_id dikirim dosen lain.
        $this->actingAs($this->akunDosenA)->get(route('bkd-kegiatan.edit', $baru))->assertOk();
        $this->actingAs($this->akunDosenA)
            ->put(route('bkd-kegiatan.update', $baru), [
                'dosen_id' => $this->dosenB->id,
                'tahun_akademik_id' => $this->taAktif->id,
                'jenis' => 'pengabdian',
                'judul' => 'Kegiatan Baru Dosen A Diubah',
                'peran' => 'Anggota',
                'jumlah_sks' => 3.25,
            ])
            ->assertRedirect(route('bkd-kegiatan.index', ['dosen_id' => $this->dosenA->id]));

        $baru->refresh();
        $this->assertSame($this->dosenA->id, $baru->dosen_id);
        $this->assertSame('pengabdian', $baru->jenis);
        $this->assertSame('Kegiatan Baru Dosen A Diubah', $baru->judul);
        $this->assertSame('3.25', $baru->jumlah_sks);
        $this->assertNotNull($baru->file_bukti);

        // Dosen A tidak bisa mengubah/menghapus kegiatan dosen B.
        $this->actingAs($this->akunDosenA)->get(route('bkd-kegiatan.edit', $this->kegiatanB1))->assertForbidden();
        $this->actingAs($this->akunDosenA)
            ->put(route('bkd-kegiatan.update', $this->kegiatanB1), [
                'tahun_akademik_id' => $this->taAktif->id,
                'jenis' => 'penelitian',
                'judul' => 'Bajak',
                'peran' => 'Ketua',
                'jumlah_sks' => 1,
            ])
            ->assertForbidden();
        $this->actingAs($this->akunDosenA)->delete(route('bkd-kegiatan.destroy', $this->kegiatanB1))->assertForbidden();
        $this->assertNotSoftDeleted('bkd_kegiatan', ['id' => $this->kegiatanB1->id]);

        // Hapus kegiatan milik sendiri.
        $this->actingAs($this->akunDosenA)
            ->delete(route('bkd-kegiatan.destroy', $baru))
            ->assertRedirect(route('bkd-kegiatan.index', ['dosen_id' => $this->dosenA->id]));
        $this->assertSoftDeleted('bkd_kegiatan', ['id' => $baru->id]);

        // Daftar dosen A hanya memuat kegiatannya sendiri.
        $this->actingAs($this->akunDosenA)
            ->get(route('bkd-kegiatan.index'))
            ->assertOk()
            ->assertSee('Penelitian Model Prediksi Akademik')
            ->assertDontSee('Pengabdian Masyarakat Desa Digital');

        // Dosen tanpa profil: halaman daftar aman, form tambah ditolak.
        $dosenTanpaProfil = $this->pengguna('dosen');
        $this->actingAs($dosenTanpaProfil)->get(route('bkd-kegiatan.index'))->assertOk();
        $this->actingAs($dosenTanpaProfil)->get(route('bkd-kegiatan.create'))->assertForbidden();
    }

    public function test_crud_kegiatan_bkd_untuk_admin_dan_operator_prodi(): void
    {
        Storage::fake('unggahan');

        // Operator TI boleh mengelola dosen prodi TI, ditolak untuk dosen prodi SI.
        $this->actingAs($this->operatorTi)->get(route('bkd-kegiatan.index'))->assertOk()
            ->assertSee('Penelitian Model Prediksi Akademik')
            ->assertDontSee('Pengabdian Masyarakat Desa Digital');
        $this->actingAs($this->operatorTi)->get(route('bkd-kegiatan.edit', $this->kegiatanA1))->assertOk();
        $this->actingAs($this->operatorTi)->get(route('bkd-kegiatan.edit', $this->kegiatanB1))->assertForbidden();
        $this->actingAs($this->operatorTi)->delete(route('bkd-kegiatan.destroy', $this->kegiatanB1))->assertForbidden();

        $this->actingAs($this->operatorTi)
            ->post(route('bkd-kegiatan.store'), [
                'dosen_id' => $this->dosenB->id,
                'tahun_akademik_id' => $this->taAktif->id,
                'jenis' => 'penelitian',
                'judul' => 'Bajak Prodi Lain',
                'peran' => 'Ketua',
                'jumlah_sks' => 2,
            ])
            ->assertForbidden();
        $this->assertDatabaseMissing('bkd_kegiatan', ['judul' => 'Bajak Prodi Lain']);

        $this->actingAs($this->operatorTi)
            ->post(route('bkd-kegiatan.store'), [
                'dosen_id' => $this->dosenA->id,
                'tahun_akademik_id' => $this->taAktif->id,
                'jenis' => 'penunjang',
                'judul' => 'Kegiatan Input Operator',
                'peran' => 'Anggota',
                'jumlah_sks' => 1.5,
            ])
            ->assertRedirect(route('bkd-kegiatan.index', ['dosen_id' => $this->dosenA->id]));
        $this->assertDatabaseHas('bkd_kegiatan', ['judul' => 'Kegiatan Input Operator', 'dosen_id' => $this->dosenA->id]);

        // Admin SDM dan admin akademik boleh mengelola semua dosen.
        foreach ([$this->adminSdm, $this->adminAkademik] as $admin) {
            $this->actingAs($admin)->get(route('bkd-kegiatan.index'))->assertOk()
                ->assertSee('Penelitian Model Prediksi Akademik')
                ->assertSee('Pengabdian Masyarakat Desa Digital');

            $this->actingAs($admin)
                ->post(route('bkd-kegiatan.store'), [
                    'dosen_id' => $this->dosenB->id,
                    'tahun_akademik_id' => $this->taAktif->id,
                    'jenis' => 'penelitian',
                    'judul' => 'Kegiatan Input '.$admin->id,
                    'peran' => 'Anggota',
                    'jumlah_sks' => 1,
                ])
                ->assertRedirect(route('bkd-kegiatan.index', ['dosen_id' => $this->dosenB->id]));
        }
    }

    public function test_lembar_bkd_merge_pengajaran_bimbingan_penguji_tugas_dan_kegiatan(): void
    {
        $service = app(BkdService::class);
        $dosenA = $this->dosenA->fresh();
        $data = $service->lembar($dosenA, $this->taAktif->id);

        $this->assertSame(7.0, (float) $data['ringkasan']['sks_pengajaran']);
        $this->assertSame(4.0, (float) $data['ringkasan']['sks_penelitian']);
        $this->assertSame(3.0, (float) $data['ringkasan']['sks_pengabdian']);
        $this->assertSame(1.0, (float) $data['ringkasan']['sks_penunjang']);
        $this->assertSame(15.0, (float) $data['ringkasan']['total_sks']);
        $this->assertSame(4, $data['ringkasan']['jumlah_kegiatan']);
        $this->assertSame(1, $data['ringkasan']['bimbingan_aktif']);
        $this->assertSame(1, $data['ringkasan']['sesi_bimbingan']);
        $this->assertSame(1, $data['ringkasan']['sidang_penguji']);
        $this->assertSame(1, $data['ringkasan']['tugas_struktural_aktif']);
        $this->assertCount(2, $data['pengajaran']['baris']);
        $this->assertCount(1, $data['bimbingan']['baris']);
        $this->assertCount(1, $data['penguji']['baris']);
        $this->assertCount(1, $data['tugas']['baris']);
        $this->assertCount(4, $data['kegiatan']);
        $this->assertSame('Bagian Akademik TI', $data['unit_kerja']);
        $this->assertSame('Ketua Program Studi', $data['jabatan_struktural_aktif']);

        // Lembar semester lama: hanya pengajaran 2 SKS, tanpa kegiatan TA aktif.
        $lama = $service->lembar($dosenA, $this->taLama->id);
        $this->assertSame(2.0, (float) $lama['ringkasan']['total_sks']);
        $this->assertSame(0, $lama['ringkasan']['jumlah_kegiatan']);

        // Halaman Lembar BKD admin.
        $this->actingAs($this->adminAkademik)
            ->get(route('bkd.lembar', ['dosen_id' => $this->dosenA->id, 'tahun_akademik_id' => $this->taAktif->id]))
            ->assertOk()
            ->assertSee('Dr. Andi Wijaya')
            ->assertSee('0501018501')
            ->assertSee('Program Studi TI')
            ->assertSee('Lektor Kepala')
            ->assertSee('Bagian Akademik TI')
            ->assertSee('Ketua Program Studi')
            ->assertSee('Sistem Parkir Cerdas Berbasis IoT')
            ->assertSee('Analisis Keamanan Jaringan Kampus')
            ->assertSee('Penelitian Model Prediksi Akademik')
            ->assertDontSee('Pengabdian Masyarakat Desa Digital')
            ->assertSee('15,00');

        // Admin tanpa memilih dosen tetap aman.
        $this->actingAs($this->adminSdm)->get(route('bkd.lembar'))->assertOk()
            ->assertSee('Pilih dosen dan tahun akademik');

        // Operator TI hanya boleh dosen prodinya.
        $this->actingAs($this->operatorTi)
            ->get(route('bkd.lembar', ['dosen_id' => $this->dosenA->id, 'tahun_akademik_id' => $this->taAktif->id]))
            ->assertOk()
            ->assertSee('Dr. Andi Wijaya');
        $this->actingAs($this->operatorTi)
            ->get(route('bkd.lembar', ['dosen_id' => $this->dosenB->id]))
            ->assertForbidden();

        // Dosen hanya melihat lembar miliknya sendiri, walau memaksa dosen_id lain.
        $this->actingAs($this->akunDosenA)
            ->get(route('bkd.lembar', ['dosen_id' => $this->dosenB->id, 'tahun_akademik_id' => $this->taAktif->id]))
            ->assertOk()
            ->assertSee('Dr. Andi Wijaya')
            ->assertSee('Penelitian Model Prediksi Akademik')
            ->assertDontSee('Siti Rahma, M.Kom.')
            ->assertDontSee('Pengabdian Masyarakat Desa Digital')
            ->assertViewHas('dosen', fn ($dosen) => $dosen !== null && $dosen->id === $this->dosenA->id);

        // Dosen tanpa profil tetap aman.
        $this->actingAs($this->pengguna('dosen'))
            ->get(route('bkd.lembar'))
            ->assertOk()
            ->assertSee('Akun ini belum terhubung ke data dosen.');
    }

    public function test_cetak_dan_pdf_lembar_bkd_dengan_kop_templat_ttd_dan_catatan_verifikasi(): void
    {
        PengaturanSistem::aktif()->update([
            'templat_surat' => 'elegan_bingkai',
            'dokumen_footer' => 'Footer Uji BKD',
        ]);

        $query = ['dosen_id' => $this->dosenA->id, 'tahun_akademik_id' => $this->taAktif->id];

        $this->actingAs($this->adminAkademik)
            ->get(route('bkd.lembar.cetak', $query))
            ->assertOk()
            ->assertSee('STMIK Nusantara Uji')
            ->assertSee('Lembar Beban Kerja Dosen (BKD)')
            ->assertSee('tpl-elegan_bingkai', false)
            ->assertSee('Dr. Andi Wijaya')
            ->assertSee('0501018501')
            ->assertSee('Bagian Akademik TI')
            ->assertSee('Ringkasan SKS')
            ->assertSee('15,00')
            ->assertSee('Catatan Verifikasi')
            ->assertSee('Verifikasi Lembar BKD')
            ->assertSee('Dosen yang bersangkutan')
            ->assertSee('Ketua Program Studi')
            ->assertSee('data:image/svg+xml;base64,', false)
            ->assertSee('Footer Uji BKD');

        $resPdf = $this->actingAs($this->adminAkademik)->get(route('bkd.lembar.pdf', $query));
        $resPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resPdf->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $resPdf->headers->get('Content-Disposition'));
        $this->assertStringContainsString('lembar-bkd-0501018501', (string) $resPdf->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $resPdf->getContent());
        $this->assertGreaterThan(1000, strlen((string) $resPdf->getContent()));

        // Dosen A boleh mencetak & PDF miliknya sendiri.
        $this->actingAs($this->akunDosenA)->get(route('bkd.lembar.cetak', $query))->assertOk();
        $this->actingAs($this->akunDosenA)->get(route('bkd.lembar.pdf', $query))->assertOk();

        // Operator prodi lain ditolak.
        $this->actingAs($this->operatorTi)
            ->get(route('bkd.lembar.pdf', ['dosen_id' => $this->dosenB->id]))
            ->assertForbidden();
    }

    public function test_rekap_bkd_filter_hak_akses_dan_ekspor_semua_format(): void
    {
        $this->actingAs($this->adminAkademik)
            ->get(route('bkd.rekap', ['tahun_akademik_id' => $this->taAktif->id]))
            ->assertOk()
            ->assertSee('Rekap Beban Kerja Dosen (BKD)')
            ->assertSee('Dr. Andi Wijaya')
            ->assertSee('Siti Rahma, M.Kom.')
            ->assertSee('15,00')
            ->assertSee('20,00') // total 15 + (3 pengajaran + 2 pengabdian) = 20
            ->assertViewHas('hasil', function (array $hasil) {
                $barisA = $hasil['baris']->firstWhere('dosen_id', $this->dosenA->id);
                $barisB = $hasil['baris']->firstWhere('dosen_id', $this->dosenB->id);

                return $barisA !== null
                    && $barisB !== null
                    && (float) $barisA['total_sks'] === 15.0
                    && (float) $barisB['total_sks'] === 5.0
                    && (float) $hasil['ringkasan']['total_sks'] === 20.0
                    && $hasil['ringkasan']['total_dosen'] === 2;
            });

        // Filter prodi SI.
        $this->actingAs($this->adminAkademik)
            ->get(route('bkd.rekap', ['tahun_akademik_id' => $this->taAktif->id, 'prodi_id' => $this->prodiSi->id]))
            ->assertOk()
            ->assertSee('Siti Rahma, M.Kom.')
            ->assertDontSee('Dr. Andi Wijaya')
            ->assertViewHas('hasil', fn (array $hasil) => (float) $hasil['ringkasan']['total_sks'] === 5.0 && $hasil['ringkasan']['total_dosen'] === 1);

        // Filter TA lama: hanya pengajaran 2 SKS milik A.
        $this->actingAs($this->adminAkademik)
            ->get(route('bkd.rekap', ['tahun_akademik_id' => $this->taLama->id]))
            ->assertOk()
            ->assertViewHas('hasil', fn (array $hasil) => (float) $hasil['ringkasan']['total_sks'] === 2.0);

        // Operator TI hanya melihat dosen prodi TI walau memaksa prodi SI.
        $this->actingAs($this->operatorTi)
            ->get(route('bkd.rekap', ['tahun_akademik_id' => $this->taAktif->id, 'prodi_id' => $this->prodiSi->id]))
            ->assertOk()
            ->assertSee('Dr. Andi Wijaya')
            ->assertDontSee('Siti Rahma, M.Kom.')
            ->assertViewHas('hasil', fn (array $hasil) => $hasil['baris']->count() === 1 && (float) $hasil['ringkasan']['total_sks'] === 15.0);

        // Dosen hanya melihat miliknya sendiri.
        $this->actingAs($this->akunDosenA)
            ->get(route('bkd.rekap', ['tahun_akademik_id' => $this->taAktif->id]))
            ->assertOk()
            ->assertSee('Dr. Andi Wijaya')
            ->assertDontSee('Siti Rahma, M.Kom.')
            ->assertViewHas('hasil', fn (array $hasil) => $hasil['baris']->count() === 1 && $hasil['baris']->first()['dosen_id'] === $this->dosenA->id);

        // Ekspor XLSX.
        $resXlsx = $this->actingAs($this->adminAkademik)
            ->get(route('bkd.rekap.xlsx', ['tahun_akademik_id' => $this->taAktif->id]));
        $resXlsx->assertOk();
        $this->assertStringContainsString('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', (string) $resXlsx->headers->get('Content-Type'));
        $this->assertStringContainsString('rekap-bkd-', (string) $resXlsx->headers->get('Content-Disposition'));
        $barisXlsx = $this->bacaXlsx($resXlsx->baseResponse);
        $this->assertSame(['NIDN', 'Nama Dosen', 'Program Studi', 'Jabatan Akademik'], array_slice($barisXlsx[0], 0, 4));
        $this->assertCount(4, $barisXlsx); // header + 2 dosen + TOTAL
        $this->assertSame('TOTAL', $barisXlsx[3][0]);
        $this->assertEquals(20, $barisXlsx[3][8]);

        // Ekspor CSV (BOM + titik koma).
        $resCsv = $this->actingAs($this->adminAkademik)
            ->get(route('bkd.rekap.csv', ['tahun_akademik_id' => $this->taAktif->id]));
        $resCsv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $resCsv->headers->get('Content-Type'));
        $this->assertStringContainsString('rekap-bkd-', (string) $resCsv->headers->get('Content-Disposition'));
        $this->assertStringStartsWith("\xEF\xBB\xBF", (string) file_get_contents($resCsv->baseResponse->getFile()->getPathname()));
        $barisCsv = $this->bacaCsv($resCsv->baseResponse);
        $this->assertSame('NIDN', $barisCsv[0][0]);
        $this->assertCount(4, $barisCsv);
        $this->assertSame('TOTAL', $barisCsv[3][0]);

        // Ekspor PDF.
        $resPdf = $this->actingAs($this->adminAkademik)
            ->get(route('bkd.rekap.pdf', ['tahun_akademik_id' => $this->taAktif->id]));
        $resPdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $resPdf->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $resPdf->headers->get('Content-Disposition'));
        $this->assertStringContainsString('rekap-bkd-', (string) $resPdf->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', (string) $resPdf->getContent());
        $this->assertGreaterThan(1000, strlen((string) $resPdf->getContent()));

        // Ekspor operator TI dengan prodi SI tetap terbatas ke prodi TI.
        $resCsvOperator = $this->actingAs($this->operatorTi)
            ->get(route('bkd.rekap.csv', ['tahun_akademik_id' => $this->taAktif->id, 'prodi_id' => $this->prodiSi->id]));
        $resCsvOperator->assertOk();
        $barisOperator = $this->bacaCsv($resCsvOperator->baseResponse);
        $nidnOperator = array_column(array_slice($barisOperator, 1), 0);
        $this->assertContains('0501018501', $nidnOperator);
        $this->assertNotContains('0502028602', $nidnOperator);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function buatKegiatan(Dosen $dosen, TahunAkademik $tahunAkademik, array $data = []): BkdKegiatan
    {
        return BkdKegiatan::create(array_merge([
            'dosen_id' => $dosen->id,
            'tahun_akademik_id' => $tahunAkademik->id,
            'jenis' => 'penelitian',
            'judul' => 'Kegiatan Uji '.uniqid(),
            'peran' => 'Anggota',
            'jumlah_sks' => 1,
        ], $data));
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
