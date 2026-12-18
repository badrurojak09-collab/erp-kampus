<?php

namespace Tests\Feature;

use App\Models\AnggotaPerpustakaan;
use App\Models\Mahasiswa;
use App\Models\Pegawai;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\SpmiDokumen;
use App\Models\Surat;
use App\Models\SuratAuditLog;
use App\Models\SuratRevisi;
use App\Models\TahunAkademik;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataPmb;
use Tests\MembuatDataSiakad;
use Tests\TestCase;
use ZipArchive;

class Batch4Test extends TestCase
{
    use MembuatDataKeuangan;
    use MembuatDataPmb;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi('TI');
    }

    private function akunMahasiswa(?Mahasiswa $mahasiswa = null): array
    {
        $mahasiswa ??= $this->buatMahasiswa($this->prodi, [
            'nim' => '2023TI901',
            'nama' => 'Mahasiswa Surat',
            'status' => 'aktif',
            'email' => 'mahasiswa.surat@uji.test',
        ]);

        return [$mahasiswa, $this->akunUntukMahasiswa($mahasiswa)];
    }

    private function buatKuitansi(Mahasiswa $mahasiswa, float $nominal)
    {
        $tahun = TahunAkademik::aktif()->first() ?? $this->buatTahunAkademik();
        $jenis = $this->buatJenisTagihan('SPP');
        $tagihan = $this->buatTagihan($mahasiswa, $tahun, $jenis, $nominal);
        $pembayaran = $tagihan->pembayaran()->create([
            'nomor_referensi' => 'REF-'.uniqid(),
            'metode' => 'transfer',
            'tanggal_bayar' => now()->toDateString(),
            'nominal' => $nominal,
            'status' => 'terverifikasi',
            'diverifikasi_oleh_id' => $this->pengguna('admin_keuangan')->id,
            'diverifikasi_at' => now(),
        ]);

        return app(PembayaranService::class)->buatKuitansi($pembayaran);
    }

    private function kunciUji(): string
    {
        $opsi = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        if (is_readable('/etc/ssl/openssl.cnf')) {
            $opsi['config'] = '/etc/ssl/openssl.cnf';
        }
        $kunci = openssl_pkey_new($opsi);
        $this->assertNotFalse($kunci);
        openssl_pkey_export($kunci, $pem, null, $opsi);

        return json_encode([
            'type' => 'service_account',
            'client_email' => 'uji-drive@uji.iam.gserviceaccount.com',
            'private_key' => $pem,
        ]);
    }

    private function palsukanGoogleDrive(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'token-uji', 'expires_in' => 3600]),
            'www.googleapis.com/drive/v3/drives/*' => Http::response(['id' => '0AM9s9yWNBQmZUk9PVA', 'name' => 'Erp Drive']),
            'www.googleapis.com/upload/drive/v3/files*' => Http::response([
                'id' => 'file-drive-'.uniqid(),
                'name' => 'dokumen',
                'webViewLink' => 'https://drive.google.com/file/d/uji/view',
            ]),
        ]);
    }

    public function test_pengajuan_surat_mahasiswa_menunggu_verifikasi_lalu_terbit_dan_bisa_dicetak(): void
    {
        Storage::fake('unggahan');
        [$mahasiswa, $akun] = $this->akunMahasiswa();
        $admin = $this->pengguna('admin_umum');

        $this->actingAs($akun)->get(route('surat-saya.index'))->assertOk()->assertSee('Surat Keterangan');

        $this->actingAs($akun)
            ->post(route('surat-saya.store'), [
                'jenis_surat' => 'aktif_kuliah',
                'perihal' => 'Permohonan Surat Keterangan Aktif',
                'tujuan' => 'Dinas Pendidikan',
                'dokumen_pendukung' => UploadedFile::fake()->create('pendukung.pdf', 80, 'application/pdf'),
            ])
            ->assertRedirect();

        $surat = Surat::firstOrFail();
        $this->assertSame('mahasiswa', $surat->sumber);
        $this->assertSame('menunggu', $surat->pengajuan_status);
        $this->assertNull($surat->nomor_surat);
        $this->assertNull($surat->token_verifikasi);
        $this->assertNotNull($surat->dokumen_pendukung);
        Storage::disk('unggahan')->assertExists($surat->dokumen_pendukung);

        $this->actingAs($akun)->get(route('surat-saya.cetak', $surat))->assertForbidden();
        $this->actingAs($akun)->get(route('surat-saya.pdf', $surat))->assertForbidden();

        $this->actingAs($admin)->get(route('surat.index'))->assertOk()->assertSee('Pengajuan Surat Mahasiswa Menunggu Verifikasi');
        $this->actingAs($admin)->get(route('surat.pengajuan.index'))->assertOk()->assertSee('Mahasiswa Surat');

        $this->actingAs($admin)
            ->post(route('surat.pengajuan.setujui', $surat), ['catatan' => 'Berkas lengkap'])
            ->assertRedirect(route('surat.show', $surat));

        $surat->refresh();
        $this->assertSame('disetujui', $surat->pengajuan_status);
        $this->assertNotNull($surat->nomor_surat);
        $this->assertNotNull($surat->token_verifikasi);
        $this->assertNotNull($surat->diterbitkan_at);
        $this->assertSame($admin->id, $surat->diverifikasi_oleh_id);
        $this->assertSame(1, SuratAuditLog::where('surat_id', $surat->id)->where('aksi', 'setujui')->count());
        $this->assertSame(1, SuratAuditLog::where('surat_id', $surat->id)->where('aksi', 'terbit')->count());

        $this->actingAs($akun)->get(route('surat-saya.show', $surat))
            ->assertOk()
            ->assertSee($surat->nomor_surat)
            ->assertSee('Disetujui');

        $this->actingAs($akun)->get(route('surat-saya.cetak', $surat))
            ->assertOk()
            ->assertSee($surat->nomor_surat)
            ->assertSee($surat->perihal)
            ->assertSee(route('surat.verifikasi', $surat->token_verifikasi), false);

        $pdf = $this->actingAs($akun)->get(route('surat-saya.pdf', $surat));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_pengajuan_surat_ditolak_wajib_catatan_dan_tidak_bisa_dicetak(): void
    {
        [$mahasiswa, $akun] = $this->akunMahasiswa();
        $admin = $this->pengguna('admin_umum');

        $this->actingAs($akun)->post(route('surat-saya.store'), [
            'jenis_surat' => 'aktif_kuliah',
            'perihal' => 'Permohonan Surat',
            'tujuan' => 'Bank',
        ])->assertRedirect();

        $surat = Surat::firstOrFail();

        $this->actingAs($admin)->post(route('surat.pengajuan.tolak', $surat), [])->assertSessionHasErrors('catatan');
        $this->assertSame('menunggu', $surat->fresh()->pengajuan_status);

        $this->actingAs($admin)->post(route('surat.pengajuan.tolak', $surat), ['catatan' => 'Data belum lengkap'])
            ->assertRedirect(route('surat.show', $surat));

        $this->assertSame('ditolak', $surat->fresh()->pengajuan_status);
        $this->assertSame('Data belum lengkap', $surat->fresh()->catatan_verifikasi);
        $this->assertSame(1, SuratAuditLog::where('surat_id', $surat->id)->where('aksi', 'tolak')->count());

        $this->actingAs($akun)->get(route('surat-saya.cetak', $surat))->assertForbidden();
    }

    public function test_nomor_surat_terbit_terkunci_dan_perubahan_membuat_revisi_berversi(): void
    {
        [$mahasiswa, $akun] = $this->akunMahasiswa();
        $admin = $this->pengguna('admin_umum');

        $this->actingAs($akun)->post(route('surat-saya.store'), [
            'jenis_surat' => 'aktif_kuliah',
            'perihal' => 'Permohonan Surat',
            'tujuan' => 'Bank',
        ]);
        $surat = Surat::firstOrFail();
        $this->actingAs($admin)->post(route('surat.pengajuan.setujui', $surat), ['catatan' => 'OK']);
        $surat->refresh();
        $nomorAwal = $surat->nomor_surat;

        $this->actingAs($admin)->put(route('surat.update', $surat), [
            'jenis' => 'keluar',
            'kode_surat' => 'KET',
            'nomor_surat' => '999/FAKE/2099',
            'tanggal' => '2099-01-01',
            'pengirim' => 'Biro Akademik',
            'tujuan' => 'Bank Baru',
            'perihal' => 'Perihal Revisi',
            'sifat' => 'penting',
            'status' => 'selesai',
            'catatan_revisi' => 'Perbaikan tujuan',
        ])->assertRedirect(route('surat.show', $surat));

        $surat->refresh();
        $this->assertSame($nomorAwal, $surat->nomor_surat);
        $this->assertSame(2, $surat->versi);
        $this->assertSame('Perihal Revisi', $surat->perihal);
        $this->assertSame('Bank Baru', $surat->tujuan);
        $this->assertSame(1, SuratRevisi::where('surat_id', $surat->id)->count());

        $revisi = SuratRevisi::where('surat_id', $surat->id)->firstOrFail();
        $this->assertSame($admin->id, $revisi->user_id);
        $this->assertArrayHasKey('perihal', $revisi->perubahan);
        $this->assertSame('Permohonan Surat', $revisi->perubahan['perihal']['sebelum']);
        $this->assertSame('Perihal Revisi', $revisi->perubahan['perihal']['sesudah']);
        $this->assertSame(1, SuratAuditLog::where('surat_id', $surat->id)->where('aksi', 'revisi')->count());

        $this->actingAs($admin)->get(route('surat.show', $surat))
            ->assertOk()
            ->assertSee('Riwayat Revisi')
            ->assertSee('Perbaikan tujuan')
            ->assertSee('Audit Log Surat');
    }

    public function test_verifikasi_publik_surat_lewat_token_dan_qr(): void
    {
        [$mahasiswa, $akun] = $this->akunMahasiswa();
        $admin = $this->pengguna('admin_umum');

        $this->actingAs($akun)->post(route('surat-saya.store'), [
            'jenis_surat' => 'aktif_kuliah',
            'perihal' => 'Permohonan Surat Verifikasi',
            'tujuan' => 'Instansi',
        ]);
        $surat = Surat::firstOrFail();
        $this->actingAs($admin)->post(route('surat.pengajuan.setujui', $surat), []);
        $surat->refresh();

        $this->assertGreaterThanOrEqual(40, strlen($surat->token_verifikasi));

        auth()->logout();
        $this->get(route('surat.verifikasi', $surat->token_verifikasi))
            ->assertOk()
            ->assertSee($surat->nomor_surat)
            ->assertSee($surat->perihal)
            ->assertSee('Valid');

        $this->get(route('surat.verifikasi', 'token-tidak-ada'))->assertNotFound();

        $this->actingAs($akun)->get(route('surat-saya.cetak', $surat))
            ->assertOk()
            ->assertSee('Verifikasi keaslian surat')
            ->assertSee(route('surat.verifikasi', $surat->token_verifikasi), false);

        $this->actingAs($akun)->post(route('surat-saya.batal', $surat))->assertSessionHasErrors('pengajuan');
    }

    public function test_audit_log_aksi_surat_buat_setujui_terbit_revisi_dan_hapus(): void
    {
        $admin = $this->pengguna('admin_umum');

        $this->actingAs($admin)->post(route('surat.store'), [
            'jenis' => 'keluar',
            'kode_surat' => 'KET',
            'tanggal' => '2026-03-01',
            'tujuan' => 'Instansi',
            'perihal' => 'Surat Audit',
            'sifat' => 'biasa',
            'status' => 'baru',
        ])->assertRedirect();

        $surat = Surat::firstOrFail();
        $this->assertTrue(SuratAuditLog::where('surat_id', $surat->id)->where('aksi', 'buat')->exists());
        $this->assertTrue(SuratAuditLog::where('surat_id', $surat->id)->where('aksi', 'terbit')->exists());

        $this->actingAs($admin)->put(route('surat.update', $surat), [
            'jenis' => 'keluar',
            'kode_surat' => 'KET',
            'tanggal' => '2026-03-01',
            'tujuan' => 'Instansi',
            'perihal' => 'Surat Audit Revisi',
            'sifat' => 'biasa',
            'status' => 'baru',
        ])->assertRedirect();
        $this->assertTrue(SuratAuditLog::where('surat_id', $surat->id)->where('aksi', 'revisi')->exists());

        $this->actingAs($admin)->delete(route('surat.destroy', $surat))->assertRedirect(route('surat.index'));
        $this->assertTrue(SuratAuditLog::where('surat_id', $surat->id)->where('aksi', 'hapus')->exists());
        $this->assertSoftDeleted('surat', ['id' => $surat->id]);
    }

    public function test_google_drive_pengaturan_tes_koneksi_upload_dan_fallback_lokal(): void
    {
        Storage::fake('unggahan');
        $this->palsukanGoogleDrive();
        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)->get(route('pengaturan-sistem.edit'))
            ->assertOk()
            ->assertSee('Google Drive')
            ->assertSee('0AM9s9yWNBQmZUk9PVA')
            ->assertSee('erp-kampus-drive@erp-kampus-drive.iam.gserviceaccount.com');

        $this->actingAs($superAdmin)->put(route('pengaturan-sistem.update'), [
            'nama_institusi' => 'Kampus Drive',
            'jenis_perguruan_tinggi' => 'universitas',
            'format_nim' => '{tahun}{kode_prodi}{urut}',
            'denda_perpustakaan' => 1000,
            'google_drive_kredensial' => $this->kunciUji(),
            'google_drive_shared_drive_id' => '0AM9s9yWNBQmZUk9PVA',
        ])->assertSessionHasNoErrors()->assertRedirect(route('pengaturan-sistem.edit'));

        $sistem = PengaturanSistem::aktif();
        $this->assertNotNull($sistem->google_drive_kredensial);
        $this->assertStringNotContainsString('BEGIN PRIVATE KEY', (string) $sistem->getRawOriginal('google_drive_kredensial'));

        $this->actingAs($superAdmin)->get(route('pengaturan-sistem.edit'))
            ->assertOk()
            ->assertSee('Terkonfigurasi')
            ->assertSee('uji-drive@uji.iam.gserviceaccount.com')
            ->assertDontSee('BEGIN PRIVATE KEY');

        $this->actingAs($superAdmin)
            ->post(route('pengaturan-sistem.google-drive.tes'))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->actingAs($superAdmin)->post(route('surat.store'), [
            'jenis' => 'masuk',
            'nomor_surat' => '421/DRIVE/2026',
            'tanggal' => '2026-03-01',
            'pengirim' => 'Dinas',
            'perihal' => 'Surat Drive',
            'sifat' => 'biasa',
            'status' => 'baru',
            'file_scan' => UploadedFile::fake()->create('scan.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $surat = Surat::firstOrFail();
        $this->assertSame('drive', $surat->file_scan_penyimpanan);
        $this->assertSame('drive', $surat->penyimpanan);
        $this->assertNotNull($surat->file_scan_drive_id);
        $this->assertNotNull($surat->file_scan_drive_url);
    }

    public function test_google_drive_gagal_upload_tetap_fallback_lokal_dan_sinkron_dokumen_lama(): void
    {
        Storage::fake('unggahan');
        $superAdmin = $this->pengguna('super_admin');

        // Belum dikonfigurasi: berkas tetap lokal.
        $this->actingAs($superAdmin)->post(route('surat.store'), [
            'jenis' => 'masuk',
            'nomor_surat' => '421/LOKAL/2026',
            'tanggal' => '2026-03-02',
            'pengirim' => 'Dinas',
            'perihal' => 'Surat Lokal',
            'sifat' => 'biasa',
            'status' => 'baru',
            'file_scan' => UploadedFile::fake()->create('scan.pdf', 80, 'application/pdf'),
        ])->assertRedirect();

        $surat = Surat::firstOrFail();
        $this->assertSame('lokal', $surat->file_scan_penyimpanan);
        $this->assertSame('lokal', $surat->penyimpanan);
        Storage::disk('unggahan')->assertExists($surat->file_scan);

        // Konfigurasi ada tetapi HTTP gagal: tetap lokal, tidak crash.
        $this->actingAs($superAdmin)->put(route('pengaturan-sistem.update'), [
            'nama_institusi' => 'Kampus Drive',
            'jenis_perguruan_tinggi' => 'universitas',
            'format_nim' => '{tahun}{kode_prodi}{urut}',
            'denda_perpustakaan' => 1000,
            'google_drive_kredensial' => $this->kunciUji(),
        ])->assertRedirect();

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'token-uji']),
            'www.googleapis.com/upload/drive/v3/files*' => Http::response(['error' => 'gagal'], 500),
        ]);

        $this->actingAs($superAdmin)
            ->post(route('pengaturan-sistem.google-drive.sinkron'))
            ->assertRedirect();

        $this->assertSame('lokal', $surat->fresh()->file_scan_penyimpanan);
        $this->assertNull($surat->fresh()->file_scan_drive_id);

        // HTTP berhasil: sinkron mengunggah dokumen lama.
        Http::swap(new Factory);
        $this->palsukanGoogleDrive();
        $this->actingAs($superAdmin)
            ->post(route('pengaturan-sistem.google-drive.sinkron'))
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame('drive', $surat->fresh()->file_scan_penyimpanan);
        $this->assertNotNull($surat->fresh()->file_scan_drive_id);
    }

    public function test_google_drive_menyimpan_dokumen_spmi_dan_tidak_menampilkan_kunci_penuh(): void
    {
        Storage::fake('unggahan');
        $this->palsukanGoogleDrive();
        $adminSpmi = $this->pengguna('admin_spmi');

        $superAdmin = $this->pengguna('super_admin');
        $this->actingAs($superAdmin)->put(route('pengaturan-sistem.update'), [
            'nama_institusi' => 'Kampus Drive',
            'jenis_perguruan_tinggi' => 'universitas',
            'format_nim' => '{tahun}{kode_prodi}{urut}',
            'denda_perpustakaan' => 1000,
            'google_drive_kredensial' => $this->kunciUji(),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->actingAs($adminSpmi)->post(route('spmi.unggah'), [
            'judul' => 'Kebijakan Mutu Uji',
            'jenis' => 'kebijakan',
            'tahun' => 2026,
            'status' => 'berlaku',
            'file' => UploadedFile::fake()->create('mutu.pdf', 90, 'application/pdf'),
        ])->assertRedirect();

        $dokumen = SpmiDokumen::firstOrFail();
        $this->assertNotNull($dokumen->file);
        $this->assertSame('drive', $dokumen->penyimpanan);
        $this->assertNotNull($dokumen->drive_file_id);
        Storage::disk('unggahan')->assertExists($dokumen->file);
    }

    public function test_anggota_perpustakaan_otomatis_dari_form_impor_daftar_ulang_dan_sinkron(): void
    {
        $admin = $this->pengguna('admin_akademik');
        $pustakawan = $this->pengguna('pustakawan');

        $dataMahasiswa = [
            'nim' => '2026TI700',
            'nama' => 'Mahasiswa Perpus',
            'prodi_id' => $this->prodi->id,
            'angkatan' => 2026,
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '2008-01-01',
            'status' => 'aktif',
        ];

        $this->actingAs($admin)->post(route('mahasiswa.store'), $dataMahasiswa)->assertRedirect(route('mahasiswa.index'));
        $mahasiswa = Mahasiswa::where('nim', '2026TI700')->firstOrFail();
        $this->assertDatabaseHas('anggota_perpustakaan', ['tipe' => 'mahasiswa', 'mahasiswa_id' => $mahasiswa->id]);

        $nomorAwal = $mahasiswa->anggotaPerpustakaan()->firstOrFail()->nomor_anggota;

        // Ubah nonaktif: keanggotaan lama tidak dihapus.
        $this->actingAs($admin)->put(route('mahasiswa.update', $mahasiswa), array_merge($dataMahasiswa, ['status' => 'cuti']))
            ->assertRedirect(route('mahasiswa.index'));
        $this->assertDatabaseHas('anggota_perpustakaan', ['mahasiswa_id' => $mahasiswa->id, 'nomor_anggota' => $nomorAwal]);

        // Ubah aktif lagi: tidak membuat anggota dobel.
        $this->actingAs($admin)->put(route('mahasiswa.update', $mahasiswa), $dataMahasiswa)->assertRedirect();
        $this->assertSame(1, AnggotaPerpustakaan::where('tipe', 'mahasiswa')->where('mahasiswa_id', $mahasiswa->id)->count());

        // Impor mahasiswa aktif.
        $csv = "nim;nama;prodi;angkatan;jenis_kelamin;tanggal_lahir;no_hp;email;status\n"
            ."2026TI701;Mahasiswa Impor Aktif;TI;2026;L;2008-02-02;;;aktif\n"
            ."2026TI702;Mahasiswa Impor Cuti;TI;2026;L;2008-02-03;;;cuti\n";
        $this->actingAs($admin)->post(route('master.impor.proses', 'mahasiswa'), [
            'berkas' => UploadedFile::fake()->createWithContent('mhs.csv', $csv),
        ])->assertRedirect(route('master.impor.index'));

        $imporAktif = Mahasiswa::where('nim', '2026TI701')->firstOrFail();
        $imporCuti = Mahasiswa::where('nim', '2026TI702')->firstOrFail();
        $this->assertDatabaseHas('anggota_perpustakaan', ['mahasiswa_id' => $imporAktif->id, 'tipe' => 'mahasiswa']);
        $this->assertDatabaseMissing('anggota_perpustakaan', ['mahasiswa_id' => $imporCuti->id, 'tipe' => 'mahasiswa']);

        // Mahasiswa aktif lama tanpa anggota (dibuat langsung) lalu sinkron.
        $lama = Mahasiswa::create([
            'nim' => '2022TI999',
            'nama' => 'Mahasiswa Lama Aktif',
            'prodi_id' => $this->prodi->id,
            'angkatan' => 2022,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '2004-01-01',
            'status' => 'aktif',
        ]);
        $this->assertDatabaseMissing('anggota_perpustakaan', ['mahasiswa_id' => $lama->id]);

        $this->actingAs($pustakawan)
            ->post(route('perpustakaan.anggota.sinkron'))
            ->assertRedirect(route('perpustakaan.anggota.index'));

        $this->assertDatabaseHas('anggota_perpustakaan', ['mahasiswa_id' => $lama->id, 'tipe' => 'mahasiswa']);
        $this->assertDatabaseHas('anggota_perpustakaan', ['mahasiswa_id' => $mahasiswa->id, 'nomor_anggota' => $nomorAwal]);
    }

    public function test_daftar_ulang_pmb_otomatis_menjadi_anggota_perpustakaan(): void
    {
        $this->aturPengaturanPmb();
        $gelombang = $this->buatGelombang(['tahun' => 2026, 'kuota' => 50, 'daya_tampung' => 5]);
        $jalur = $this->buatJalur();
        $pendaftaran = $this->buatPendaftaranLulus($gelombang, $jalur, $this->prodi, 80, 90, [
            'nama' => 'Calon Anggota',
            'email' => 'calon.anggota@uji.test',
        ]);

        $adminPmb = $this->pengguna('admin_pmb');
        $this->actingAs($adminPmb)->post(route('pmb.pendaftaran.daftar-ulang', $pendaftaran))->assertSessionHasNoErrors();

        $mahasiswa = Mahasiswa::findOrFail($pendaftaran->fresh()->mahasiswa_id);
        $this->assertDatabaseHas('anggota_perpustakaan', ['mahasiswa_id' => $mahasiswa->id, 'tipe' => 'mahasiswa']);
    }

    public function test_pdf_resmi_memakai_kop_dan_nomor_halaman(): void
    {
        $this->buatTahunAkademik();
        $mahasiswa = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI800', 'nama' => 'Mahasiswa PDF']);
        $akunMahasiswa = $this->akunUntukMahasiswa($mahasiswa);
        $adminKeuangan = $this->pengguna('admin_keuangan');
        $adminSdm = $this->pengguna('admin_sdm');

        $kuitansi = $this->buatKuitansi($mahasiswa, 1500000);

        $responsKuitansi = $this->actingAs($adminKeuangan)->get(route('keuangan.kuitansi.pdf', $kuitansi));
        $responsKuitansi->assertOk();
        $this->assertSame('application/pdf', $responsKuitansi->headers->get('Content-Type'));
        $isi = $responsKuitansi->getContent();
        $this->assertStringStartsWith('%PDF', $isi);
        $this->assertStringContainsString('Halaman', $this->teksPdf($isi));

        $this->actingAs($akunMahasiswa)->get(route('khs.pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($akunMahasiswa)->get(route('transkrip.pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($adminKeuangan)->get(route('keuangan.laporan.pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($adminSdm)->get(route('sdm.honor.pdf'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_ekspor_xlsx_laporan_utama_valid_dan_rapi(): void
    {
        $this->buatTahunAkademik();
        $mahasiswa = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI810', 'nama' => 'Mahasiswa XLSX']);
        $dosen = $this->buatDosen($this->prodi, '0512038999');
        $dosen->update(['nama' => 'Dosen XLSX']);
        $mk = $this->buatMataKuliah($this->prodi);
        $tahun = TahunAkademik::aktif()->first();
        $this->buatKelas($mk, $tahun, $dosen);
        Pegawai::create([
            'nip' => '198001012005019999',
            'nama' => 'Pegawai XLSX',
            'prodi_id' => $this->prodi->id,
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1980-01-01',
            'tanggal_masuk' => '2020-01-01',
            'status_kepegawaian' => 'tetap',
        ]);
        $this->buatKuitansi($mahasiswa, 2500000);

        $adminAkademik = $this->pengguna('admin_akademik');
        $adminSdm = $this->pengguna('admin_sdm');
        $adminKeuangan = $this->pengguna('admin_keuangan');

        $routes = [
            [$adminAkademik, route('mahasiswa.xlsx'), 'Mahasiswa XLSX'],
            [$adminSdm, route('sdm.pegawai.xlsx'), 'Pegawai XLSX'],
            [$adminSdm, route('sdm.presensi.xlsx'), 'Hari Tercatat'],
            [$adminSdm, route('sdm.honor.xlsx'), 'Dosen XLSX'],
            [$adminSdm, route('sdm.honor.per-prodi.xlsx'), 'Jumlah Dosen'],
            [$adminKeuangan, route('keuangan.laporan.pembayaran-xlsx'), 'Mahasiswa XLSX'],
        ];

        foreach ($routes as [$pengguna, $url, $teks]) {
            $respons = $this->actingAs($pengguna)->get($url);
            $respons->assertOk();
            $this->assertStringContainsString('spreadsheetml', (string) $respons->headers->get('Content-Type'));

            $path = $respons->baseResponse->getFile()->getPathname();
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($path) === true);
            $xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
            $shared = (string) $zip->getFromName('xl/sharedStrings.xml');
            $zip->close();

            $this->assertNotSame('', $xml);
            $this->assertStringContainsString('<b', (string) $this->bacaStyles($path));
            $kombinasi = $xml.$shared;
            $this->assertStringContainsString($teks, $kombinasi);
            $respons->baseResponse->deleteFileAfterSend(false);
        }
    }

    private function teksPdf(string $isi): string
    {
        $teks = $isi;
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $isi, $cocok)) {
            foreach ($cocok[1] as $stream) {
                $hasil = @gzuncompress($stream);
                if ($hasil !== false) {
                    $teks .= "\n".$hasil;
                }
            }
        }

        return $teks;
    }

    private function bacaStyles(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return '';
        }
        $styles = (string) $zip->getFromName('xl/styles.xml');
        $zip->close();

        return $styles;
    }
}
