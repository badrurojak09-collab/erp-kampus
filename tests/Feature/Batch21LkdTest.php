<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BkdKegiatan;
use App\Models\Dosen;
use App\Models\LkdKegiatan;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\BkdService;
use App\Support\MenuNavigasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use OpenSpout\Reader\CSV\Options as CsvReaderOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\MembuatDataSdm;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch21LkdTest extends TestCase
{
    use MembuatDataSdm;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodiTi;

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

    protected function setUp(): void
    {
        parent::setUp();

        PengaturanSistem::aktif()->update([
            'nama_institusi' => 'STMIK Nusantara Uji',
        ]);

        $this->prodiTi = $this->buatProdi('TI');
        $this->buatProdi('SI');
        $this->taAktif = $this->buatTahunAkademik(true);
        $this->taLama = $this->buatTahunAkademik(false);

        $this->dosenA = $this->buatDosen($this->prodiTi, '0501018501');
        $this->dosenA->update(['nama' => 'Dr. Andi Wijaya', 'jabatan_akademik' => 'Lektor Kepala']);
        $this->dosenB = $this->buatDosen($this->prodiTi, '0502028602');
        $this->dosenB->update(['nama' => 'Siti Rahma, M.Kom.']);

        $this->superAdmin = $this->pengguna('super_admin');
        $this->adminAkademik = $this->pengguna('admin_akademik');
        $this->adminSdm = $this->pengguna('admin_sdm');
        $this->operatorTi = $this->pengguna('operator_prodi');
        $this->operatorTi->update(['prodi_id' => $this->prodiTi->id]);

        $this->akunDosenA = $this->akunUntukDosen($this->dosenA);
        $this->akunDosenB = $this->akunUntukDosen($this->dosenB);

        $mhs = $this->buatMahasiswa($this->prodiTi, ['nama' => 'Budi Santoso']);
        $this->akunMahasiswa = $this->akunUntukMahasiswa($mhs);

        // Rencana BKD sederhana (penelitian 2 SKS) untuk lembar/rekap.
        BkdKegiatan::create([
            'dosen_id' => $this->dosenA->id,
            'tahun_akademik_id' => $this->taAktif->id,
            'jenis' => 'penelitian',
            'judul' => 'Penelitian Rencana BKD',
            'peran' => 'Ketua',
            'jumlah_sks' => 2,
        ]);
    }

    public function test_skema_dan_model_lkd(): void
    {
        $this->assertTrue(Schema::hasTable('lkd_kegiatan'));
        $this->assertTrue(Schema::hasColumns('lkd_kegiatan', [
            'dosen_id', 'tahun_akademik_id', 'jenis', 'judul', 'peran', 'keterangan', 'jumlah_sks',
            'status_verifikasi', 'catatan_asesor', 'diverifikasi_oleh', 'diverifikasi_pada', 'deleted_at',
        ]));

        $kegiatan = $this->buatLkd($this->dosenA, $this->taAktif);
        $this->assertSame($this->dosenA->id, $kegiatan->dosen->id);
        $this->assertSame($this->taAktif->id, $kegiatan->tahunAkademik->id);
        $this->assertSame('belum', $kegiatan->status_verifikasi);
        $this->assertSame('Belum diverifikasi', $kegiatan->label_status);
        $this->assertSame('Pendidikan', $kegiatan->label_jenis);

        $kegiatan->delete();
        $this->assertSoftDeleted('lkd_kegiatan', ['id' => $kegiatan->id]);
    }

    public function test_dosen_tambah_realisasi_dan_terkunci_setelah_diverifikasi(): void
    {
        $this->actingAs($this->akunDosenA)->get(route('bkd.lkd.index'))->assertOk();
        $this->actingAs($this->akunDosenA)->get(route('bkd.lkd.create'))->assertOk();

        // Dosen A menambah realisasi; dosen_id dipaksa ke dosen B tetap tersimpan untuk dosen A.
        $this->actingAs($this->akunDosenA)
            ->post(route('bkd.lkd.store'), [
                'dosen_id' => $this->dosenB->id,
                'tahun_akademik_id' => $this->taAktif->id,
                'jenis' => 'pendidikan',
                'judul' => 'Mengajar mata kuliah baru',
                'peran' => 'Pengampu',
                'jumlah_sks' => 6,
                'keterangan' => 'Realisasi semester aktif',
            ])
            ->assertRedirect(route('bkd.lkd.index', ['dosen_id' => $this->dosenA->id]))
            ->assertSessionHas('sukses');

        $baru = LkdKegiatan::where('judul', 'Mengajar mata kuliah baru')->firstOrFail();
        $this->assertSame($this->dosenA->id, $baru->dosen_id);
        $this->assertSame('belum', $baru->status_verifikasi);

        // Validasi: jumlah_sks di atas 24 ditolak.
        $this->actingAs($this->akunDosenA)
            ->post(route('bkd.lkd.store'), [
                'tahun_akademik_id' => $this->taAktif->id,
                'jenis' => 'penelitian',
                'judul' => 'SKS Terlalu Besar',
                'peran' => 'Ketua',
                'jumlah_sks' => 25,
            ])
            ->assertSessionHasErrors('jumlah_sks');

        // Dosen boleh ubah selama status belum.
        $this->actingAs($this->akunDosenA)->get(route('bkd.lkd.edit', $baru))->assertOk();
        $this->actingAs($this->akunDosenA)
            ->put(route('bkd.lkd.update', $baru), [
                'tahun_akademik_id' => $this->taAktif->id,
                'jenis' => 'pendidikan',
                'judul' => 'Mengajar mata kuliah baru (revisi)',
                'peran' => 'Pengampu',
                'jumlah_sks' => 8,
            ])
            ->assertRedirect(route('bkd.lkd.index', ['dosen_id' => $this->dosenA->id]));
        $this->assertSame('8.00', $baru->fresh()->jumlah_sks);

        // Dosen tidak bisa mengubah/menghapus milik dosen lain.
        $milikB = $this->buatLkd($this->dosenB, $this->taAktif);
        $this->actingAs($this->akunDosenA)->get(route('bkd.lkd.edit', $milikB))->assertForbidden();
        $this->actingAs($this->akunDosenA)->delete(route('bkd.lkd.destroy', $milikB))->assertForbidden();

        // Asesor verifikasi.
        $this->actingAs($this->adminSdm)
            ->post(route('bkd.lkd.verifikasi', $baru), [
                'status' => 'memenuhi',
                'catatan_asesor' => 'Bukti sesuai.',
                'tanggal_verifikasi' => '2026-12-20',
            ])
            ->assertRedirect();

        $baru->refresh();
        $this->assertSame('memenuhi', $baru->status_verifikasi);
        $this->assertSame('Bukti sesuai.', $baru->catatan_asesor);
        $this->assertSame($this->adminSdm->id, $baru->diverifikasi_oleh);
        $this->assertSame('2026-12-20', $baru->diverifikasi_pada->toDateString());
        $this->assertTrue(AuditLog::where('aksi', 'lkd.diverifikasi')->where('model_id', $baru->id)->exists());

        // Setelah diverifikasi, dosen terkunci (edit/update/hapus 403).
        $this->actingAs($this->akunDosenA)->get(route('bkd.lkd.edit', $baru))->assertForbidden();
        $this->actingAs($this->akunDosenA)
            ->put(route('bkd.lkd.update', $baru), [
                'tahun_akademik_id' => $this->taAktif->id,
                'jenis' => 'pendidikan',
                'judul' => 'Bajak setelah verifikasi',
                'peran' => 'Pengampu',
                'jumlah_sks' => 1,
            ])
            ->assertForbidden();
        $this->actingAs($this->akunDosenA)->delete(route('bkd.lkd.destroy', $baru))->assertForbidden();
        $this->assertSame('Mengajar mata kuliah baru (revisi)', $baru->fresh()->judul);

        // Admin SDM juga tidak bisa mengubah langsung kegiatan yang sudah diverifikasi.
        $this->actingAs($this->adminSdm)->get(route('bkd.lkd.edit', $baru))->assertForbidden();
        $this->actingAs($this->adminSdm)
            ->put(route('bkd.lkd.update', $baru), [
                'dosen_id' => $this->dosenA->id,
                'tahun_akademik_id' => $this->taAktif->id,
                'jenis' => 'pendidikan',
                'judul' => 'Ubah paksa admin',
                'peran' => 'Pengampu',
                'jumlah_sks' => 2,
            ])
            ->assertForbidden();

        // Buka verifikasi oleh admin SDM mengembalikan ke belum dan tercatat di audit log.
        $this->actingAs($this->adminSdm)
            ->post(route('bkd.lkd.buka-verifikasi', $baru))
            ->assertRedirect();
        $baru->refresh();
        $this->assertSame('belum', $baru->status_verifikasi);
        $this->assertNull($baru->catatan_asesor);
        $this->assertNull($baru->diverifikasi_oleh);
        $this->assertNull($baru->diverifikasi_pada);
        $this->assertTrue(AuditLog::where('aksi', 'lkd.buka_verifikasi')->where('model_id', $baru->id)->exists());

        // Setelah dibuka, dosen bisa menghapus kembali.
        $this->actingAs($this->akunDosenA)
            ->delete(route('bkd.lkd.destroy', $baru))
            ->assertRedirect(route('bkd.lkd.index', ['dosen_id' => $this->dosenA->id]));
        $this->assertSoftDeleted('lkd_kegiatan', ['id' => $baru->id]);
    }

    public function test_akses_dan_menu_per_peran(): void
    {
        $kegiatan = $this->buatLkd($this->dosenA, $this->taAktif);

        // Dosen tidak boleh membuka halaman verifikasi dan tidak melihat menunya.
        $this->actingAs($this->akunDosenA)->get(route('bkd.lkd.verifikasi.index'))->assertForbidden();
        $this->actingAs($this->akunDosenA)
            ->post(route('bkd.lkd.verifikasi', $kegiatan), ['status' => 'memenuhi'])
            ->assertForbidden();
        $labelsDosen = $this->kumpulkanLabelMenu($this->akunDosenA);
        $this->assertContains('Lembar BKD dan LKD', $labelsDosen);
        $this->assertContains('Kegiatan LKD', $labelsDosen);
        $this->assertNotContains('Verifikasi LKD', $labelsDosen);

        // Admin akademik dan operator prodi: lihat Kegiatan LKD dan Rekap BKD, tanpa Verifikasi LKD.
        foreach ([$this->adminAkademik, $this->operatorTi] as $pengguna) {
            $this->actingAs($pengguna)->get(route('bkd.lkd.index'))->assertOk();
            $this->actingAs($pengguna)->get(route('bkd.rekap'))->assertOk();
            $this->actingAs($pengguna)->get(route('bkd.lkd.verifikasi.index'))->assertForbidden();

            $labels = $this->kumpulkanLabelMenu($pengguna);
            $this->assertContains('Kegiatan LKD', $labels);
            $this->assertContains('Lembar BKD dan LKD', $labels);
            $this->assertContains('Rekap BKD', $labels);
            $this->assertNotContains('Verifikasi LKD', $labels);
        }

        // Super admin dan admin SDM: lihat Verifikasi LKD dan boleh mengakses halamannya.
        foreach ([$this->superAdmin, $this->adminSdm] as $asesor) {
            $this->actingAs($asesor)->get(route('bkd.lkd.verifikasi.index'))->assertOk();
            $labels = $this->kumpulkanLabelMenu($asesor);
            $this->assertContains('Kegiatan LKD', $labels);
            $this->assertContains('Verifikasi LKD', $labels);
            $this->assertContains('Lembar BKD dan LKD', $labels);
        }

        // Peran tidak berwenang ditolak.
        foreach ([$this->akunMahasiswa, $this->pengguna('admin_keuangan'), $this->pengguna('pustakawan')] as $terlarang) {
            $this->actingAs($terlarang)->get(route('bkd.lkd.index'))->assertForbidden();
            $this->actingAs($terlarang)->get(route('bkd.lkd.verifikasi.index'))->assertForbidden();
            $this->actingAs($terlarang)->post(route('bkd.lkd.store'), [])->assertForbidden();
        }
    }

    public function test_verifikasi_satu_per_satu_dan_massal(): void
    {
        $kegiatan1 = $this->buatLkd($this->dosenA, $this->taAktif, ['judul' => 'Kegiatan Satu', 'jumlah_sks' => 4]);
        $kegiatan2 = $this->buatLkd($this->dosenA, $this->taAktif, ['judul' => 'Kegiatan Dua', 'jumlah_sks' => 3]);
        $kegiatan3 = $this->buatLkd($this->dosenB, $this->taAktif, ['judul' => 'Kegiatan Tiga', 'jumlah_sks' => 2]);

        // Satu per satu dengan catatan dan tanggal.
        $this->actingAs($this->adminSdm)
            ->post(route('bkd.lkd.verifikasi', $kegiatan1), [
                'status' => 'memenuhi',
                'catatan_asesor' => 'Lengkap.',
                'tanggal_verifikasi' => '2026-12-15',
            ])
            ->assertRedirect();
        $kegiatan1->refresh();
        $this->assertSame('memenuhi', $kegiatan1->status_verifikasi);
        $this->assertSame('Lengkap.', $kegiatan1->catatan_asesor);
        $this->assertSame('2026-12-15', $kegiatan1->diverifikasi_pada->toDateString());

        // Massal: dua kegiatan sekaligus.
        $this->actingAs($this->adminSdm)
            ->post(route('bkd.lkd.verifikasi.massal'), [
                'ids' => [$kegiatan2->id, $kegiatan3->id],
                'status' => 'tidak_memenuhi',
                'catatan_asesor' => 'Bukti belum lengkap.',
                'tanggal_verifikasi' => '2026-12-16',
            ])
            ->assertRedirect();
        foreach ([$kegiatan2, $kegiatan3] as $item) {
            $item->refresh();
            $this->assertSame('tidak_memenuhi', $item->status_verifikasi);
            $this->assertSame('Bukti belum lengkap.', $item->catatan_asesor);
            $this->assertSame('2026-12-16', $item->diverifikasi_pada->toDateString());
            $this->assertSame($this->adminSdm->id, $item->diverifikasi_oleh);
            $this->assertTrue(AuditLog::where('aksi', 'lkd.diverifikasi')->where('model_id', $item->id)->exists());
        }

        // Halaman verifikasi menampilkan data dan catatan.
        $this->actingAs($this->adminSdm)
            ->get(route('bkd.lkd.verifikasi.index', ['tahun_akademik_id' => $this->taAktif->id]))
            ->assertOk()
            ->assertSee('Verifikasi LKD')
            ->assertSee('Kegiatan Satu')
            ->assertSee('Lengkap.')
            ->assertSee('Tidak Memenuhi');

        // Tanggal kosong memakai waktu sekarang.
        $kegiatan4 = $this->buatLkd($this->dosenA, $this->taAktif, ['judul' => 'Kegiatan Empat', 'jumlah_sks' => 1]);
        $this->actingAs($this->superAdmin)
            ->post(route('bkd.lkd.verifikasi', $kegiatan4), ['status' => 'memenuhi'])
            ->assertRedirect();
        $kegiatan4->refresh();
        $this->assertNotNull($kegiatan4->diverifikasi_pada);
        $this->assertSame($this->superAdmin->id, $kegiatan4->diverifikasi_oleh);
    }

    public function test_hitungan_pemenuhan_mentok_16_dan_kinerja_lebih(): void
    {
        $service = app(BkdService::class);

        // Dosen A: memenuhi 10 + 8 = 18 SKS, tidak memenuhi 2 SKS, belum 3 SKS.
        $this->buatLkd($this->dosenA, $this->taAktif, ['judul' => 'Memenuhi 10', 'jumlah_sks' => 10, 'status_verifikasi' => 'memenuhi']);
        $this->buatLkd($this->dosenA, $this->taAktif, ['judul' => 'Memenuhi 8', 'jumlah_sks' => 8, 'status_verifikasi' => 'memenuhi']);
        $this->buatLkd($this->dosenA, $this->taAktif, ['judul' => 'Tidak Memenuhi 2', 'jumlah_sks' => 2, 'status_verifikasi' => 'tidak_memenuhi']);
        $this->buatLkd($this->dosenA, $this->taAktif, ['judul' => 'Belum 3', 'jumlah_sks' => 3, 'status_verifikasi' => 'belum']);
        // Dosen B: memenuhi 5 SKS (tidak lewat batas).
        $this->buatLkd($this->dosenB, $this->taAktif, ['judul' => 'Memenuhi 5', 'jumlah_sks' => 5, 'status_verifikasi' => 'memenuhi']);

        $data = $service->lembar($this->dosenA->fresh(), $this->taAktif->id);
        $ringkas = $data['ringkasan'];
        $this->assertSame(18.0, (float) $ringkas['lkd_sks_memenuhi']);
        $this->assertSame(16.0, (float) $ringkas['lkd_sks_terpenuhi']);
        $this->assertSame(2.0, (float) $ringkas['lkd_sks_kinerja_lebih']);
        $this->assertSame(2.0, (float) $ringkas['lkd_sks_tidak_memenuhi']);
        $this->assertSame(3.0, (float) $ringkas['lkd_sks_belum']);
        $this->assertSame(4, $ringkas['lkd_jumlah']);
        $this->assertSame(1, $ringkas['lkd_jumlah_belum']);
        $this->assertSame(2, $ringkas['lkd_jumlah_memenuhi']);
        $this->assertSame(1, $ringkas['lkd_jumlah_tidak_memenuhi']);
        $this->assertCount(4, $data['lkd']);

        $pemenuhan = $service->pemenuhanLkd(10.5);
        $this->assertSame(10.5, $pemenuhan['sks_memenuhi']);
        $this->assertSame(10.5, $pemenuhan['sks_terpenuhi']);
        $this->assertSame(0.0, $pemenuhan['sks_kinerja_lebih']);

        $hasil = $service->rekap(['prodi_id' => null, 'tahun_akademik_id' => $this->taAktif->id, 'dosen_id' => null]);
        $barisA = $hasil['baris']->firstWhere('dosen_id', $this->dosenA->id);
        $barisB = $hasil['baris']->firstWhere('dosen_id', $this->dosenB->id);
        $this->assertSame(18.0, (float) $barisA['lkd_sks_memenuhi']);
        $this->assertSame(16.0, (float) $barisA['lkd_sks_terpenuhi']);
        $this->assertSame(2.0, (float) $barisA['lkd_sks_kinerja_lebih']);
        $this->assertSame(1, $barisA['lkd_jumlah_belum']);
        $this->assertSame(5.0, (float) $barisB['lkd_sks_memenuhi']);
        $this->assertSame(5.0, (float) $barisB['lkd_sks_terpenuhi']);
        $this->assertSame(0.0, (float) $barisB['lkd_sks_kinerja_lebih']);
        $this->assertSame(0, $barisB['lkd_jumlah_belum']);
        $this->assertSame(23.0, (float) $hasil['ringkasan']['lkd_sks_memenuhi']);
        $this->assertSame(21.0, (float) $hasil['ringkasan']['lkd_sks_terpenuhi']);
        $this->assertSame(2.0, (float) $hasil['ringkasan']['lkd_sks_kinerja_lebih']);
        $this->assertSame(1, $hasil['ringkasan']['lkd_jumlah_belum']);

        // Lembar menampilkan ringkasan pemenuhan dan kinerja lebih.
        $this->actingAs($this->adminAkademik)
            ->get(route('bkd.lembar', ['dosen_id' => $this->dosenA->id, 'tahun_akademik_id' => $this->taAktif->id]))
            ->assertOk()
            ->assertSee('Lembar BKD dan LKD')
            ->assertSee('Realisasi LKD')
            ->assertSee('16,00 SKS')
            ->assertSee('kinerja lebih 2,00 SKS')
            ->assertSee('Memenuhi 10')
            ->assertSee('Tidak Memenuhi')
            ->assertSee('Belum diverifikasi')
            ->assertSee('Belum 3');

        // Lembar PDF dan cetak tidak error.
        $resLembarPdf = $this->actingAs($this->adminAkademik)
            ->get(route('bkd.lembar.pdf', ['dosen_id' => $this->dosenA->id, 'tahun_akademik_id' => $this->taAktif->id]));
        $resLembarPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $resLembarPdf->getContent());
        $this->actingAs($this->adminAkademik)
            ->get(route('bkd.lembar.cetak', ['dosen_id' => $this->dosenA->id, 'tahun_akademik_id' => $this->taAktif->id]))
            ->assertOk()
            ->assertSee('Realisasi LKD')
            ->assertSee('kinerja lebih 2,00 SKS');
    }

    public function test_rekap_bkd_memuat_kolom_lkd_dan_semua_ekspor(): void
    {
        $this->buatLkd($this->dosenA, $this->taAktif, ['judul' => 'Memenuhi 18', 'jumlah_sks' => 18, 'status_verifikasi' => 'memenuhi']);
        $this->buatLkd($this->dosenA, $this->taAktif, ['judul' => 'Belum 2', 'jumlah_sks' => 2, 'status_verifikasi' => 'belum']);
        $this->buatLkd($this->dosenB, $this->taAktif, ['judul' => 'Memenuhi 4', 'jumlah_sks' => 4, 'status_verifikasi' => 'memenuhi']);
        // Data tahun akademik lain tidak ikut dihitung.
        $this->buatLkd($this->dosenA, $this->taLama, ['judul' => 'Memenuhi 9 lama', 'jumlah_sks' => 9, 'status_verifikasi' => 'memenuhi']);

        $this->actingAs($this->adminAkademik)
            ->get(route('bkd.rekap', ['tahun_akademik_id' => $this->taAktif->id]))
            ->assertOk()
            ->assertSee('LKD SKS Memenuhi')
            ->assertSee('LKD SKS Terpenuhi (maks 16)')
            ->assertSee('LKD Kinerja Lebih')
            ->assertSee('LKD Belum Diverifikasi')
            ->assertSee('16,00')
            ->assertSee('2,00');

        $query = ['tahun_akademik_id' => $this->taAktif->id];

        // XLSX.
        $resXlsx = $this->actingAs($this->adminAkademik)->get(route('bkd.rekap.xlsx', $query));
        $resXlsx->assertOk();
        $barisXlsx = $this->bacaXlsx($resXlsx->baseResponse);
        $this->assertCount(17, $barisXlsx[0]);
        $this->assertSame('LKD SKS Memenuhi', $barisXlsx[0][13]);
        $this->assertSame('LKD SKS Terpenuhi (maks 16)', $barisXlsx[0][14]);
        $this->assertSame('LKD Kinerja Lebih', $barisXlsx[0][15]);
        $this->assertSame('LKD Belum Diverifikasi', $barisXlsx[0][16]);
        $barisTOTAL = end($barisXlsx);
        $this->assertSame('TOTAL', $barisTOTAL[0]);
        $this->assertEquals(22.0, $barisTOTAL[13]);
        $this->assertEquals(20.0, $barisTOTAL[14]);
        $this->assertEquals(2.0, $barisTOTAL[15]);
        $this->assertEquals(1, $barisTOTAL[16]);

        // CSV.
        $resCsv = $this->actingAs($this->adminAkademik)->get(route('bkd.rekap.csv', $query));
        $resCsv->assertOk();
        $barisCsv = $this->bacaCsv($resCsv->baseResponse);
        $this->assertCount(17, $barisCsv[0]);
        $this->assertSame('LKD Belum Diverifikasi', $barisCsv[0][16]);
        $this->assertEquals(22.0, end($barisCsv)[13]);

        // PDF.
        $resPdf = $this->actingAs($this->adminAkademik)->get(route('bkd.rekap.pdf', $query));
        $resPdf->assertOk();
        $this->assertStringStartsWith('%PDF-', (string) $resPdf->getContent());
        $this->assertGreaterThan(1000, strlen((string) $resPdf->getContent()));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function buatLkd(Dosen $dosen, TahunAkademik $tahunAkademik, array $data = []): LkdKegiatan
    {
        $kegiatan = LkdKegiatan::create(array_merge([
            'dosen_id' => $dosen->id,
            'tahun_akademik_id' => $tahunAkademik->id,
            'jenis' => 'pendidikan',
            'judul' => 'Kegiatan LKD Uji '.uniqid(),
            'peran' => 'Anggota',
            'jumlah_sks' => 1,
        ], array_diff_key($data, ['status_verifikasi' => true])));

        if (isset($data['status_verifikasi']) && $data['status_verifikasi'] !== 'belum') {
            $kegiatan->forceFill(['status_verifikasi' => $data['status_verifikasi']])->save();
        }

        return $kegiatan;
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
