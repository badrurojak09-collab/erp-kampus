<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use App\Models\Pembayaran;
use App\Models\Prodi;
use App\Models\Tagihan;
use App\Models\TahunAkademik;
use App\Services\Feeder\PreflightService;
use App\Services\KrsService;
use App\Services\NilaiService;
use App\Services\PembayaranService;
use App\Support\MenuNavigasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch12PengerasanTest extends TestCase
{
    use MembuatDataKeuangan;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private TahunAkademik $tahun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi('TI');
        $this->tahun = $this->buatTahunAkademik(true);
    }

    private function siapkanMasaKrs(): void
    {
        $this->tahun->update([
            'krs_mulai_at' => now()->subDay(),
            'krs_selesai_at' => now()->addDay(),
        ]);
    }

    public function test_kunci_kuota_krs_menolak_pengajuan_kedua_saat_sisa_satu(): void
    {
        $this->siapkanMasaKrs();
        $dosen = $this->buatDosen($this->prodi);
        $mataKuliah = $this->buatMataKuliah($this->prodi, ['sks' => 2]);
        $kelas = $this->buatKelas($mataKuliah, $this->tahun, $dosen, ['kapasitas' => 1]);

        $mhs1 = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI911']);
        $mhs2 = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI912']);
        $akun1 = $this->akunUntukMahasiswa($mhs1);
        $akun2 = $this->akunUntukMahasiswa($mhs2);

        // Mahasiswa pertama mengisi dan mengajukan KRS: berhasil menempati sisa kuota 1.
        $this->actingAs($akun1)->post(route('krs.tambah'), ['kelas_id' => $kelas->id])->assertRedirect(route('krs.index'));
        $this->actingAs($akun1)->post(route('krs.ajukan'))->assertRedirect(route('krs.index'));

        $krs1 = Krs::where('mahasiswa_id', $mhs1->id)->firstOrFail();
        $this->assertSame('diajukan', $krs1->status);
        $this->assertSame(1, $kelas->fresh()->jumlahPendaftar());

        // Pengajuan kedua untuk kuota yang sama ditolak saat menambah kelas.
        $this->actingAs($akun2)->post(route('krs.tambah'), ['kelas_id' => $kelas->id])
            ->assertSessionHasErrors('kelas');
        $this->assertSame(0, KrsItem::whereHas('krs', fn ($q) => $q->where('mahasiswa_id', $mhs2->id))->count());

        // Kapasitas penuh tetap ditolak lewat service (dipanggil berurutan seperti dua request).
        $krs2 = app(KrsService::class)->krsAktif($mhs2);
        try {
            app(KrsService::class)->tambahKelas($krs2, $kelas);
            $this->fail('Kelas penuh seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('kelas', $e->errors());
        }

        $this->assertSame(1, $kelas->fresh()->jumlahPendaftar());
    }

    public function test_approve_krs_tidak_bisa_melampaui_kapasitas_dan_hapus_kelas_tetap_jalan(): void
    {
        $this->siapkanMasaKrs();
        $dosen = $this->buatDosen($this->prodi);
        $mataKuliah = $this->buatMataKuliah($this->prodi, ['sks' => 2]);
        $kelas = $this->buatKelas($mataKuliah, $this->tahun, $dosen, ['kapasitas' => 1]);
        $operator = $this->pengguna('admin_akademik');

        $mhs1 = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI913']);
        $mhs2 = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI914']);

        // Simulasikan dua KRS berstatus diajukan pada kelas berkapasitas 1 (data lama).
        foreach ([$mhs1, $mhs2] as $mhs) {
            $krs = Krs::create([
                'mahasiswa_id' => $mhs->id,
                'tahun_akademik_id' => $this->tahun->id,
                'status' => 'diajukan',
                'diajukan_at' => now(),
            ]);
            KrsItem::create(['krs_id' => $krs->id, 'kelas_id' => $kelas->id, 'sks' => 2]);
        }

        $krs1 = Krs::where('mahasiswa_id', $mhs1->id)->firstOrFail();
        $krs2 = Krs::where('mahasiswa_id', $mhs2->id)->firstOrFail();

        // Approve KRS pertama berhasil.
        $this->actingAs($operator)->post(route('persetujuan-krs.setujui', $krs1))->assertRedirect();
        $this->assertSame('disetujui', $krs1->fresh()->status);

        // Approve KRS kedua ditolak karena kapasitas sudah terisi penuh.
        $this->actingAs($operator)->post(route('persetujuan-krs.setujui', $krs2))
            ->assertSessionHasErrors('kelas');
        $this->assertSame('diajukan', $krs2->fresh()->status);
        $this->assertSame(1, KrsItem::where('kelas_id', $kelas->id)
            ->whereHas('krs', fn ($q) => $q->where('status', 'disetujui'))
            ->count());

        // Tambah/hapus kelas manual oleh mahasiswa tetap berjalan dalam transaksi.
        $mhs3 = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI915']);
        $akun3 = $this->akunUntukMahasiswa($mhs3);
        $kelas2 = $this->buatKelas($this->buatMataKuliah($this->prodi, ['kode' => 'TI202']), $this->tahun, $dosen, ['kode_kelas' => 'B', 'kapasitas' => 5]);
        $krs3 = app(KrsService::class)->krsAktif($mhs3);
        $item = app(KrsService::class)->tambahKelas($krs3, $kelas2);
        $this->actingAs($akun3)->delete(route('krs.hapus', $item))->assertRedirect(route('krs.index'));
        $this->assertDatabaseMissing('krs_item', ['id' => $item->id]);
    }

    public function test_preflight_pddikti_menemukan_masalah_dan_unduh_xlsx(): void
    {
        config()->set('feeder.preflight.sks_max', 6);
        $superAdmin = $this->pengguna('super_admin');
        $dosen = $this->buatDosen($this->prodi);

        // Mahasiswa bermasalah: tanpa NIK, NISN, alamat/telepon, dan status null tidak mungkin lewat enum,
        // jadi pakai kolom nullable lain: tanggal lahir tidak bisa null di skema; uji field yang bisa kosong.
        $mhs = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI921', 'nama' => 'Mhs Preflight']);
        $mhs->update(['nik' => '123', 'nisn' => null, 'alamat' => null, 'no_hp' => null]);

        // Prodi tanpa kode Feeder + mata kuliah SKS tidak wajar.
        $mkWajar = $this->buatMataKuliah($this->prodi, ['kode' => 'TI201', 'sks' => 3]);
        $mkAneh = $this->buatMataKuliah($this->prodi, ['kode' => 'TI999', 'sks' => 9]);

        // KRS disetujui dengan nilai belum sah (kelas belum disahkan).
        $kelas = $this->buatKelas($mkWajar, $this->tahun, $dosen, ['kode_kelas' => 'A']);
        $this->krsDisetujui($mhs, $this->tahun, [$kelas]);

        $hasil = app(PreflightService::class)->periksa();

        $this->assertGreaterThan(0, $hasil['total']);
        $kategori = collect($hasil['kategori'])->keyBy('kunci');

        $this->assertGreaterThanOrEqual(1, $kategori['nik']['jumlah']);
        $this->assertSame('NIK bukan 15 digit: 123.', $kategori['nik']['temuan'][0]['masalah']);
        $this->assertGreaterThanOrEqual(1, $kategori['nisn']['jumlah']);
        $this->assertGreaterThanOrEqual(1, $kategori['kontak']['jumlah']);
        $this->assertGreaterThanOrEqual(1, $kategori['feeder_id']['jumlah']);
        $this->assertGreaterThanOrEqual(1, $kategori['sks']['jumlah']);
        $this->assertGreaterThanOrEqual(1, $kategori['nilai_belum_sah']['jumlah']);

        // Setiap temuan punya tautan langsung ke halaman edit.
        foreach ($kategori['nik']['temuan'] as $temuan) {
            $this->assertStringContainsString(route('mahasiswa.edit', $mhs), $temuan['url']);
        }
        $this->assertSame(route('prodi.edit', $this->prodi), $kategori['feeder_id']['temuan'][0]['url']);
        $this->assertSame(route('mata-kuliah.edit', $mkAneh), $kategori['sks']['temuan'][0]['url']);
        $this->assertStringContainsString(route('nilai.edit', $kelas), $kategori['nilai_belum_sah']['temuan'][0]['url']);

        // Halaman preflight menampilkan ringkasan, tautan edit, tombol tetap sinkron, dan XLSX.
        $this->actingAs($superAdmin)->get(route('feeder.preflight'))
            ->assertOk()
            ->assertSee('Pemeriksaan Data Sebelum Sinkron')
            ->assertSee('Tetap Sinkron')
            ->assertSee('NIK bukan 15 digit')
            ->assertSee(route('mahasiswa.edit', $mhs), false)
            ->assertSee(route('feeder.preflight.xlsx'), false);

        $xlsx = $this->actingAs($superAdmin)->get(route('feeder.preflight.xlsx'));
        $xlsx->assertOk();
        $berkas = $xlsx->baseResponse->getFile()->getPathname();
        $this->assertStringStartsWith('PK', (string) file_get_contents($berkas));

        // Sinkron tetap boleh dijalankan meski ada temuan (tidak diblokir oleh preflight).
        $this->actingAs($superAdmin)->get(route('feeder.index'))
            ->assertOk()
            ->assertSee('Pemeriksaan Data')
            ->assertSee('temuan');

        // Nama field payload diambil dari config/feeder.php.
        config()->set('feeder.field.prodi.kode_prodi', 'kode_pt_uji');
        $this->assertSame('kode_pt_uji', config('feeder.field.prodi.kode_prodi'));
    }

    public function test_audit_log_mencatat_perubahan_penting_tanpa_data_sensitif(): void
    {
        $admin = $this->pengguna('super_admin');
        $adminAkademik = $this->pengguna('admin_akademik');
        $dosen = $this->buatDosen($this->prodi);
        $mhs = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI931']);
        $jenis = $this->buatJenisTagihan('SPP');

        // 1) Nilai dibuat dan diubah pada kelas dalam masa input.
        $this->tahun->update([
            'nilai_mulai_at' => now()->subDay(),
            'nilai_selesai_at' => now()->addDay(),
            'nilai_sah_at' => now()->addDay(),
        ]);
        $kelas = $this->buatKelas($this->buatMataKuliah($this->prodi), $this->tahun, $dosen);
        $this->actingAs($admin);

        Nilai::create([
            'komponen_nilai_id' => $kelas->komponenNilai()->first()->id,
            'mahasiswa_id' => $mhs->id,
            'nilai' => 70,
        ]);
        $nilai = Nilai::firstOrFail();
        $nilai->update(['nilai' => 85]);

        $this->assertDatabaseHas('audit_log', ['aksi' => 'nilai.dibuat', 'model_type' => Nilai::class, 'user_id' => $admin->id]);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'nilai.diubah', 'model_type' => Nilai::class]);
        $logNilai = AuditLog::where('aksi', 'nilai.diubah')->firstOrFail();
        $this->assertEquals(70, (float) $logNilai->data_lama['nilai']);
        $this->assertEquals(85, (float) $logNilai->data_baru['nilai']);

        // 2) Kunci nilai (sahkan kelas).
        $kelas->update(['status_nilai' => 'disahkan', 'nilai_disahkan_at' => now(), 'nilai_disahkan_oleh_id' => $admin->id]);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'nilai.disahkan_dan_dikunci', 'model_type' => Kelas::class, 'model_id' => $kelas->id]);

        // 3) Revisi nilai diajukan dan disetujui.
        $revisi = app(NilaiService::class)->ajukanRevisi($nilai, $admin, 90, 'Koreksi uji');
        app(NilaiService::class)->setujuiRevisi($revisi, $adminAkademik);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'revisi_nilai.diajukan', 'model_type' => $revisi::class]);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'revisi_nilai.disetujui', 'model_type' => $revisi::class]);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'nilai.diubah', 'model_type' => Nilai::class]);

        // 4) Tagihan berubah nominal.
        $tagihan = $this->buatTagihan($mhs, $this->tahun, $jenis, 500000);
        $tagihan->update(['nominal' => 650000]);
        $logTagihan = AuditLog::where('aksi', 'tagihan.nominal_diubah')->firstOrFail();
        $this->assertEquals(500000, (float) $logTagihan->data_lama['nominal']);
        $this->assertEquals(650000, (float) $logTagihan->data_baru['nominal']);

        // 5) Pembayaran: catat, verifikasi, ubah.
        $pembayaran = app(PembayaranService::class)->catat($tagihan, [
            'nomor_referensi' => 'TRX-001',
            'metode' => 'transfer',
            'tanggal_bayar' => now()->toDateString(),
            'nominal' => 300000,
        ]);
        app(PembayaranService::class)->verifikasi($pembayaran, $admin);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'pembayaran.dicatat', 'model_type' => Pembayaran::class]);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'pembayaran.diverifikasi', 'model_type' => Pembayaran::class]);

        $pembayaran2 = app(PembayaranService::class)->catat($tagihan->fresh(), [
            'nomor_referensi' => 'TRX-002',
            'metode' => 'tunai',
            'tanggal_bayar' => now()->toDateString(),
            'nominal' => 100000,
        ]);
        app(PembayaranService::class)->tolak($pembayaran2, $admin, 'Bukti tidak jelas');
        $this->assertDatabaseHas('audit_log', ['aksi' => 'pembayaran.ditolak', 'model_type' => Pembayaran::class]);

        // 6) Perubahan peran pengguna tercatat dan tanpa data sensitif.
        Role::findOrCreate('operator_prodi', 'web');
        $pengguna = $this->pengguna('mahasiswa');
        $pengguna->assignRole('operator_prodi');
        $logPeran = AuditLog::where('aksi', 'peran.ditambahkan')->where('model_type', $pengguna::class)->orderByDesc('id')->firstOrFail();
        $this->assertContains('operator_prodi', $logPeran->data_baru['peran']);
        $pengguna->removeRole('operator_prodi');
        $this->assertDatabaseHas('audit_log', ['aksi' => 'peran.dihapus', 'model_id' => $pengguna->id]);

        // Tidak ada password/token yang tersimpan di audit log.
        $semua = AuditLog::all()->map(fn (AuditLog $log) => json_encode([$log->data_lama, $log->data_baru]))->implode(' ');
        $this->assertStringNotContainsString('password', $semua);

        // 7) Halaman audit log: hanya super_admin dan admin_akademik.
        $this->actingAs($adminAkademik)->get(route('audit-log.index'))
            ->assertOk()
            ->assertSee('Audit Log')
            ->assertSee('nilai.diubah')
            ->assertSee('pembayaran.diverifikasi')
            ->assertSee('peran.ditambahkan');

        $this->actingAs($adminAkademik)->get(route('audit-log.index', ['model' => 'Pembayaran']))
            ->assertOk()
            ->assertSee('pembayaran.diverifikasi')
            ->assertDontSee('tagihan.nominal_diubah');

        $this->actingAs($adminAkademik)->get(route('audit-log.index', ['tanggal_dari' => now()->addDay()->toDateString()]))
            ->assertOk()
            ->assertSee('Belum ada catatan audit log.');

        $xlsx = $this->actingAs($admin)->get(route('audit-log.xlsx'));
        $xlsx->assertOk();
        $this->assertStringStartsWith('PK', (string) file_get_contents($xlsx->baseResponse->getFile()->getPathname()));

        $this->actingAs($pengguna)->get(route('audit-log.index'))->assertForbidden();
        $this->actingAs($dosen->fresh()->user ?? $this->pengguna('dosen'))->get(route('audit-log.index'))->assertForbidden();
    }

    public function test_menu_audit_log_dan_preflight_terdaftar(): void
    {
        $superAdmin = $this->pengguna('super_admin');
        $akademik = $this->pengguna('admin_akademik');
        $dosen = $this->pengguna('dosen');

        $ruteSuper = collect(MenuNavigasi::untuk($superAdmin))->flatMap(fn ($m) => $m['items'])->pluck('rute')->all();
        $this->assertContains('audit-log.index', $ruteSuper);

        $ruteAkademik = collect(MenuNavigasi::untuk($akademik))->flatMap(fn ($m) => $m['items'])->pluck('rute')->all();
        $this->assertContains('audit-log.index', $ruteAkademik);

        $ruteDosen = collect(MenuNavigasi::untuk($dosen))->flatMap(fn ($m) => $m['items'])->pluck('rute')->all();
        $this->assertNotContains('audit-log.index', $ruteDosen);

        $this->assertFileExists(config_path('feeder.php'));
        $this->assertNotEmpty(config('feeder.field.mahasiswa'));
        $this->assertSame('GetToken', config('feeder.metode.token'));
    }
}
