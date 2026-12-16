<?php

namespace Tests\Feature;

use App\Models\Cuti;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\PengaturanSistem;
use App\Models\PresensiPegawai;
use App\Models\Prodi;
use App\Models\SaldoCuti;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\HonorService;
use App\Services\KalenderAkademikService;
use Database\Seeders\DosenSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataSdm;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch3Test extends TestCase
{
    use MembuatDataSdm;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private User $adminSdm;

    private User $adminAkademik;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi('TI');
        $this->adminSdm = $this->pengguna('admin_sdm');
        $this->adminAkademik = $this->pengguna('admin_akademik');
        $this->superAdmin = $this->pengguna('super_admin');
    }

    public function test_dosen_baru_dan_impor_otomatis_mendapat_akun_dosen_tanpa_dobel(): void
    {
        $this->actingAs($this->adminAkademik)
            ->post(route('dosen.store'), [
                'nidn' => '0011223344',
                'nama' => 'Dosen Baru Akun',
                'email' => 'dosen.baru@kampus.test',
                'tanggal_lahir' => '1988-03-04',
                'prodi_id' => $this->prodi->id,
                'jabatan_akademik' => 'Lektor',
                'pendidikan_terakhir' => 'S2',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('dosen.index'))
            ->assertSessionHasNoErrors();

        $dosen = Dosen::where('nidn', '0011223344')->firstOrFail();
        $this->assertNotNull($dosen->user_id);
        $akun = User::findOrFail($dosen->user_id);
        $this->assertTrue($akun->hasRole('dosen'));
        $this->assertSame('dosen.baru@kampus.test', $akun->email);
        $this->assertTrue(Hash::check('04031988', $akun->password));

        // Dosen nonaktif tidak dibuatkan akun baru.
        $this->actingAs($this->adminAkademik)
            ->post(route('dosen.store'), [
                'nidn' => '0099887766',
                'nama' => 'Dosen Nonaktif',
                'email' => 'dosen.nonaktif@kampus.test',
                'tanggal_lahir' => '1980-01-02',
                'prodi_id' => $this->prodi->id,
                'jabatan_akademik' => 'Lektor',
                'pendidikan_terakhir' => 'S2',
                'status' => 'nonaktif',
            ])
            ->assertSessionHasNoErrors();

        $nonaktif = Dosen::where('nidn', '0099887766')->firstOrFail();
        $this->assertNull($nonaktif->user_id);
        $this->assertDatabaseMissing('users', ['email' => 'dosen.nonaktif@kampus.test']);

        // Impor CSV dosen aktif otomatis membuat akun, dosen nonaktif tidak.
        $csv = "nidn;nama;prodi;jabatan_akademik;pendidikan_terakhir;status\n"
            ."0077001100;Dosen Impor Aktif;TI;Asisten Ahli;S2;aktif\n"
            ."0077002200;Dosen Impor Nonaktif;TI;Asisten Ahli;S2;nonaktif\n";

        $this->actingAs($this->superAdmin)
            ->post(route('master.impor.proses', 'dosen'), [
                'berkas' => UploadedFile::fake()->createWithContent('dosen.csv', $csv),
            ])
            ->assertSessionHas('hasil_impor', fn (array $hasil) => $hasil['berhasil'] === 2);

        $imporAktif = Dosen::where('nidn', '0077001100')->firstOrFail();
        $imporNonaktif = Dosen::where('nidn', '0077002200')->firstOrFail();
        $this->assertNotNull($imporAktif->user_id);
        $this->assertTrue($imporAktif->user->hasRole('dosen'));
        $this->assertNull($imporNonaktif->user_id);

        // Jalankan sinkron ulang: tidak boleh membuat akun dobel.
        $jumlahUserDosen = User::role('dosen')->count();
        $this->actingAs($this->adminSdm)
            ->post(route('sdm.dosen.sinkron-akun'))
            ->assertSessionHas('sukses');

        $this->assertSame($jumlahUserDosen, User::role('dosen')->count());
        $this->assertNull($imporNonaktif->fresh()->user_id);
    }

    public function test_sinkron_akun_dosen_lama_hanya_untuk_yang_aktif_dan_admin_sdm(): void
    {
        $tanpaAkunAktif = Dosen::withoutEvents(fn () => Dosen::create([
            'nidn' => '0055001100',
            'nama' => 'Dosen Lama Aktif',
            'prodi_id' => $this->prodi->id,
            'jabatan_akademik' => 'Lektor',
            'pendidikan_terakhir' => 'S2',
            'status' => 'aktif',
        ]));

        $tanpaAkunNonaktif = Dosen::withoutEvents(fn () => Dosen::create([
            'nidn' => '0055002200',
            'nama' => 'Dosen Lama Nonaktif',
            'prodi_id' => $this->prodi->id,
            'jabatan_akademik' => 'Lektor',
            'pendidikan_terakhir' => 'S2',
            'status' => 'nonaktif',
        ]));

        $this->actingAs($this->pengguna('operator_prodi'))
            ->post(route('sdm.dosen.sinkron-akun'))
            ->assertForbidden();

        $this->actingAs($this->adminSdm)
            ->post(route('sdm.dosen.sinkron-akun'))
            ->assertSessionHas('sukses');

        $this->assertNotNull($tanpaAkunAktif->fresh()->user_id);
        $this->assertTrue($tanpaAkunAktif->fresh()->user->hasRole('dosen'));
        $this->assertNull($tanpaAkunNonaktif->fresh()->user_id);
        $this->assertDatabaseMissing('users', ['email' => 'dosen.0055002200@kampus.test']);
    }

    public function test_seeder_dosen_membuat_akun_untuk_semua_dosen(): void
    {
        $this->seed();

        $this->assertSame(8, Dosen::count());
        $this->assertSame(0, Dosen::whereNull('user_id')->count());
        $this->assertTrue(Dosen::all()->every(fn (Dosen $dosen) => $dosen->user?->hasRole('dosen') === true));
        $this->assertSame(Dosen::count(), User::role('dosen')->count());

        $jumlah = User::role('dosen')->count();
        $this->seed(DosenSeeder::class);
        $this->assertSame($jumlah, User::role('dosen')->count());
        $this->assertSame(8, Dosen::count());
    }

    public function test_kalender_akademik_mengatur_jumlah_pertemuan_dan_bulan_honor(): void
    {
        $tahun = TahunAkademik::create([
            'tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2027-01-31',
            'jumlah_pertemuan' => 14,
        ]);

        $kalender = app(KalenderAkademikService::class);
        $this->assertSame(
            ['2026-09', '2026-10', '2026-11', '2026-12', '2027-01'],
            array_column($kalender->daftarBulan($tahun), 'label'),
        );
        $this->assertSame(5, $kalender->jumlahBulan($tahun));
        $this->assertSame(14, $kalender->jumlahPertemuan($tahun));

        $dosen = $this->buatDosen($this->prodi);
        $mk = $this->buatMataKuliah($this->prodi, ['sks' => 2]);
        $this->buatKelas($mk, $tahun, $dosen, [
            'hari' => 'sabtu',
            'jam_mulai' => '19:00',
            'jam_selesai' => '21:00',
        ]);
        $this->buatTarifHonor('per_jam', 100000);

        $rekap = app(HonorService::class)->rekap($tahun, null, $dosen->id)->first();
        $this->assertEquals(28, $rekap['jam_semester']);
        $this->assertEquals(2_800_000, $rekap['honor_semester']);
        $this->assertEquals(560_000, $rekap['honor_bulanan']);

        $jadwal = $kalender->tanggalPertemuan($tahun, 'sabtu');
        $this->assertCount(14, $jadwal);
        $this->assertSame('2026-09-05', $jadwal[0]->toDateString());
        $this->assertSame('2026-09-12', $jadwal[1]->toDateString());
        $this->assertSame(6, $jadwal[0]->dayOfWeekIso);

        // Pengaturan sistem dipakai bila tahun akademik tidak mengisi jumlah pertemuan.
        PengaturanSistem::aktif()->update(['pertemuan_per_semester' => 12]);
        $tahun->update(['jumlah_pertemuan' => null]);
        $this->assertSame(12, $kalender->jumlahPertemuan($tahun->fresh()));
    }

    public function test_kelas_malam_dan_akhir_pekan_memakai_jadwal_kalender_dan_batas_pertemuan(): void
    {
        $tahun = TahunAkademik::create([
            'tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2026-12-31',
            'jumlah_pertemuan' => 14,
        ]);
        $dosen = $this->buatDosen($this->prodi);
        $akunDosen = $this->akunUntukDosen($dosen);
        $mk = $this->buatMataKuliah($this->prodi);

        $this->actingAs($this->adminAkademik)
            ->post(route('kelas.store'), [
                'mata_kuliah_id' => $mk->id,
                'tahun_akademik_id' => $tahun->id,
                'dosen_id' => $dosen->id,
                'kode_kelas' => 'M',
                'ruang' => 'Ruang Malam',
                'hari' => 'minggu',
                'jam_mulai' => '19:00',
                'jam_selesai' => '21:00',
                'kapasitas' => 20,
            ])
            ->assertRedirect(route('kelas.index'))
            ->assertSessionHasNoErrors();

        $kelas = Kelas::where('kode_kelas', 'M')->firstOrFail();

        $this->actingAs($akunDosen)
            ->get(route('kelas.show', $kelas))
            ->assertOk()
            ->assertSee('Jadwal Pertemuan Mingguan')
            ->assertSee('06 Sep 2026');

        $this->actingAs($akunDosen)
            ->get(route('absensi.edit', ['kelas' => $kelas, 'pertemuan' => 14]))
            ->assertOk();

        $this->actingAs($akunDosen)
            ->get(route('absensi.edit', ['kelas' => $kelas, 'pertemuan' => 15]))
            ->assertNotFound();
    }

    public function test_cuti_berjenjang_rekomendasi_atasan_lalu_admin_sdm_dan_anti_self(): void
    {
        $atasanUser = $this->pengguna('dosen');
        $atasan = $this->buatPegawai($this->prodi, ['nama' => 'Atasan Langsung', 'user_id' => $atasanUser->id]);

        $pemohonUser = $this->pengguna('dosen');
        $pemohon = $this->buatPegawai($this->prodi, [
            'nama' => 'Pemohon Cuti',
            'user_id' => $pemohonUser->id,
            'atasan_id' => $atasan->id,
        ]);
        $jenis = $this->buatJenisCuti();
        $this->buatSaldo($pemohon, 12);

        $this->actingAs($pemohonUser)
            ->post(route('sdm.cuti.store'), [
                'jenis_cuti_id' => $jenis->id,
                'tanggal_mulai' => '2026-12-01',
                'tanggal_selesai' => '2026-12-02',
                'alasan' => 'Keperluan keluarga.',
            ])
            ->assertRedirect(route('sdm.cuti.index'));

        $cuti = Cuti::firstOrFail();
        $this->assertSame('diajukan', $cuti->status);

        // Admin SDM belum boleh memutuskan sebelum rekomendasi atasan.
        $this->actingAs($this->adminSdm)
            ->post(route('sdm.cuti.setujui', $cuti))
            ->assertSessionHasErrors('cuti');
        $this->assertSame('diajukan', $cuti->fresh()->status);

        // Atasan memberi rekomendasi.
        $this->actingAs($atasanUser)
            ->get(route('sdm.cuti.show', $cuti))
            ->assertOk()
            ->assertSee('Beri Rekomendasi');

        $this->actingAs($atasanUser)
            ->post(route('sdm.cuti.rekomendasi', $cuti), ['catatan_rekomendasi' => 'Disetujui atasan.'])
            ->assertSessionHas('sukses');

        $cuti->refresh();
        $this->assertSame('direkomendasikan', $cuti->status);
        $this->assertSame($atasanUser->id, $cuti->direkomendasikan_oleh_id);

        // Admin SDM menyetujui dan saldo dipotong.
        $this->actingAs($this->adminSdm)
            ->post(route('sdm.cuti.setujui', $cuti))
            ->assertSessionHas('sukses');

        $this->assertSame('disetujui', $cuti->fresh()->status);
        $this->assertSame(2, SaldoCuti::where('pegawai_id', $pemohon->id)->value('terpakai'));
    }

    public function test_cuti_anti_self_rekomendasi_dan_persetujuan(): void
    {
        $dosenUser = $this->pengguna('dosen');
        $pegawai = $this->buatPegawai($this->prodi, ['user_id' => $dosenUser->id]);
        $jenis = $this->buatJenisCuti();

        $cuti = Cuti::create([
            'pegawai_id' => $pegawai->id,
            'jenis_cuti_id' => $jenis->id,
            'tahun' => 2026,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-02',
            'jumlah_hari' => 2,
            'alasan' => 'Keperluan pribadi.',
            'status' => 'diajukan',
        ]);

        $this->actingAs($dosenUser)
            ->post(route('sdm.cuti.rekomendasi', $cuti))
            ->assertForbidden();
        $this->assertSame('diajukan', $cuti->fresh()->status);

        // Admin SDM yang juga pemohon tidak dapat menyetujui cutinya sendiri.
        $adminPemohon = $this->pengguna('admin_sdm');
        $pegawaiAdmin = $this->buatPegawai($this->prodi, ['user_id' => $adminPemohon->id]);
        $cutiAdmin = Cuti::create([
            'pegawai_id' => $pegawaiAdmin->id,
            'jenis_cuti_id' => $jenis->id,
            'tahun' => 2026,
            'tanggal_mulai' => '2026-12-03',
            'tanggal_selesai' => '2026-12-04',
            'jumlah_hari' => 2,
            'alasan' => 'Keperluan pribadi.',
            'status' => 'diajukan',
        ]);

        $this->actingAs($adminPemohon)
            ->post(route('sdm.cuti.setujui', $cutiAdmin))
            ->assertForbidden();
    }

    public function test_cuti_sakit_wajib_surat_dokter_dan_tersimpan_di_unggahan(): void
    {
        Storage::fake('unggahan');

        $dosenUser = $this->pengguna('dosen');
        $pegawai = $this->buatPegawai($this->prodi, ['user_id' => $dosenUser->id]);
        $jenis = $this->buatJenisCuti('SAKIT', ['nama' => 'Cuti Sakit', 'butuh_saldo' => false]);

        $this->actingAs($dosenUser)
            ->post(route('sdm.cuti.store'), [
                'jenis_cuti_id' => $jenis->id,
                'tanggal_mulai' => '2026-12-01',
                'tanggal_selesai' => '2026-12-02',
                'alasan' => 'Demam tinggi.',
            ])
            ->assertSessionHasErrors('dokumen');

        $this->assertSame(0, Cuti::count());

        $this->actingAs($dosenUser)
            ->post(route('sdm.cuti.store'), [
                'jenis_cuti_id' => $jenis->id,
                'tanggal_mulai' => '2026-12-01',
                'tanggal_selesai' => '2026-12-02',
                'alasan' => 'Demam tinggi.',
                'dokumen' => UploadedFile::fake()->create('surat-dokter.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('sdm.cuti.index'))
            ->assertSessionHasNoErrors();

        $cuti = Cuti::firstOrFail();
        $this->assertNotNull($cuti->dokumen);
        $this->assertStringStartsWith('cuti/', $cuti->dokumen);
        Storage::disk('unggahan')->assertExists($cuti->dokumen);

        $this->actingAs($dosenUser)
            ->get(route('sdm.cuti.show', $cuti))
            ->assertOk()
            ->assertSee('Lihat dokumen');

        // Nama field alternatif surat_dokter juga diterima.
        $this->actingAs($dosenUser)
            ->post(route('sdm.cuti.store'), [
                'jenis_cuti_id' => $jenis->id,
                'tanggal_mulai' => '2026-12-05',
                'tanggal_selesai' => '2026-12-05',
                'alasan' => 'Kontrol dokter.',
                'surat_dokter' => UploadedFile::fake()->create('surat-dokter-2.pdf', 80, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Cuti::count());
    }

    public function test_cuti_melahirkan_dibatasi_durasi_dan_wajib_dokumen(): void
    {
        Storage::fake('unggahan');

        $dosenUser = $this->pengguna('dosen');
        $pegawai = $this->buatPegawai($this->prodi, ['user_id' => $dosenUser->id]);
        $jenis = $this->buatJenisCuti('MELAHIRKAN', ['nama' => 'Cuti Melahirkan', 'butuh_saldo' => false]);

        // 182 hari melewati batas default 180 hari dan tanpa dokumen.
        $this->actingAs($dosenUser)
            ->post(route('sdm.cuti.store'), [
                'jenis_cuti_id' => $jenis->id,
                'tanggal_mulai' => '2026-01-01',
                'tanggal_selesai' => '2026-07-01',
                'alasan' => 'Cuti melahirkan.',
            ])
            ->assertSessionHasErrors(['tanggal_selesai', 'dokumen']);

        $this->assertSame(0, Cuti::count());

        // Dalam batas dan dengan surat keterangan lahir berhasil.
        $this->actingAs($dosenUser)
            ->post(route('sdm.cuti.store'), [
                'jenis_cuti_id' => $jenis->id,
                'tanggal_mulai' => '2026-01-01',
                'tanggal_selesai' => '2026-03-31',
                'alasan' => 'Cuti melahirkan.',
                'dokumen' => UploadedFile::fake()->create('surat-keterangan-lahir.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Cuti::count());

        // Batas dapat diubah lewat pengaturan sistem.
        $this->actingAs($this->superAdmin)
            ->put(route('pengaturan-sistem.update'), [
                'nama_institusi' => 'Kampus Uji',
                'jenis_perguruan_tinggi' => 'universitas',
                'format_nim' => '{tahun}{kode_prodi}{urut}',
                'pertemuan_per_semester' => 16,
                'cuti_melahirkan_maks_hari' => 100,
                'denda_perpustakaan' => 1000,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(100, PengaturanSistem::aktif()->cuti_melahirkan_maks_hari);

        $this->actingAs($dosenUser)
            ->post(route('sdm.cuti.store'), [
                'jenis_cuti_id' => $jenis->id,
                'tanggal_mulai' => '2026-08-01',
                'tanggal_selesai' => '2026-11-20',
                'alasan' => 'Cuti melahirkan tambahan.',
                'dokumen' => UploadedFile::fake()->create('surat-dokter.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('tanggal_selesai');
    }

    public function test_rekap_honor_per_prodi_dan_ekspor_csv_aman_excel(): void
    {
        $tahun = $this->buatTahunAkademik();
        $prodiSi = $this->buatProdi('SI');
        $dosenTi = $this->buatDosenPegawai($this->prodi)['dosen'];
        $dosenSi = $this->buatDosenPegawai($prodiSi)['dosen'];
        $dosenSi->update(['nama' => '=CMD|calc']);

        $mkTi = $this->buatMataKuliah($this->prodi, ['sks' => 3]);
        $mkSi = $this->buatMataKuliah($prodiSi, ['sks' => 2]);
        $this->buatKelas($mkTi, $tahun, $dosenTi, ['jam_mulai' => '08:00', 'jam_selesai' => '10:00']);
        $this->buatKelas($mkSi, $tahun, $dosenSi, ['jam_mulai' => '10:00', 'jam_selesai' => '12:00']);
        $this->buatTarifHonor('per_jam', 100000);

        $this->actingAs($this->adminSdm)
            ->get(route('sdm.honor.per-prodi', ['tahun_akademik_id' => $tahun->id]))
            ->assertOk()
            ->assertSee('Rekap Honor per Prodi')
            ->assertSee('Program Studi TI')
            ->assertSee('Program Studi SI')
            ->assertSee('Ekspor CSV');

        $this->actingAs($this->adminSdm)
            ->get(route('sdm.honor.per-prodi.csv', ['tahun_akademik_id' => $tahun->id]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $respons = $this->actingAs($this->adminSdm)
            ->get(route('sdm.honor.per-prodi.csv', ['tahun_akademik_id' => $tahun->id]));
        $isi = $respons->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);
        $baris = array_map(
            fn (string $baris) => str_getcsv($baris, ';'),
            array_values(array_filter(explode("\n", trim(substr($isi, 3))))),
        );
        $this->assertSame(['Prodi', 'Jumlah Dosen', 'Jumlah Kelas'], array_slice($baris[0], 0, 3));
        $this->assertSame(['S1 - Program Studi SI', '1', '1', '2'], array_slice($baris[1], 0, 4));
        $this->assertSame(['S1 - Program Studi TI', '1', '1', '3'], array_slice($baris[2], 0, 4));

        // CSV per dosen mengamankan nama yang diawali karakter formula.
        $csvDosen = $this->actingAs($this->adminSdm)
            ->get(route('sdm.honor.csv', ['tahun_akademik_id' => $tahun->id]))
            ->streamedContent();
        $this->assertStringContainsString("'=CMD|calc", $csvDosen);
        $this->assertStringNotContainsString(';=CMD|calc;', $csvDosen);

        // Operator prodi hanya melihat rekapan prodinya sendiri.
        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $this->prodi->id]);
        $this->actingAs($operator)
            ->get(route('sdm.honor.per-prodi', ['tahun_akademik_id' => $tahun->id]))
            ->assertOk()
            ->assertSee('Program Studi TI')
            ->assertDontSee('Program Studi SI');
    }

    public function test_rekap_bulanan_presensi_memakai_rentang_kalender_akademik(): void
    {
        TahunAkademik::create([
            'tahun' => '2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2027-01-31',
            'jumlah_pertemuan' => 16,
        ]);
        $pegawai = $this->buatPegawai($this->prodi);
        PresensiPegawai::create([
            'pegawai_id' => $pegawai->id,
            'tanggal' => '2026-10-05',
            'status' => 'hadir',
        ]);

        $this->actingAs($this->adminSdm)
            ->get(route('sdm.presensi.index', ['bulan' => '2026-10']))
            ->assertOk()
            ->assertSee('Rentang Kalender Akademik')
            ->assertSee('01/09/2026')
            ->assertSee('31/01/2027')
            ->assertSee('2026-09')
            ->assertSee('2027-01');
    }
}
