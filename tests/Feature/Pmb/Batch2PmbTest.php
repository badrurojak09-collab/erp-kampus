<?php

namespace Tests\Feature\Pmb;

use App\Models\AmiAudit;
use App\Models\JenisTagihan;
use App\Models\KuotaPmbProdi;
use App\Models\Mahasiswa;
use App\Models\Pembayaran;
use App\Models\PengaturanPmb;
use App\Models\Prodi;
use App\Models\SpmiDokumen;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\PmbService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\MembuatDataPmb;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch2PmbTest extends TestCase
{
    use MembuatDataPmb;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodiTi;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->pengguna('admin_pmb');
        $this->prodiTi = $this->buatProdi('TI');
        $this->aturPengaturanPmb();
    }

    public function test_mode_standar_menghitung_daya_tampung_dari_rasio_dosen_dan_cadangan(): void
    {
        $this->aturPengaturanPmb([
            'mode_kuota' => 'standar',
            'rasio_dosen_mahasiswa' => 1,
            'persen_cadangan' => 20,
        ]);

        // Dua dosen aktif, rasio 1:1 -> daya tampung 2, cadangan 20% minimal 1 -> kuota 3.
        $this->buatDosen($this->prodiTi, '0512038501');
        $this->buatDosen($this->prodiTi, '0512038502');

        $gelombang = $this->buatGelombang([
            'kuota' => 50,
            'daya_tampung' => 10,
            'pakai_standar' => true,
        ]);

        $service = app(PmbService::class);
        $standar = $service->standarProdi($this->prodiTi);

        $this->assertSame(2, $standar['dosen']);
        $this->assertSame(2, $standar['daya_tampung']);
        $this->assertSame(1, $standar['cadangan']);
        $this->assertSame(3, $standar['kuota']);
        $this->assertSame(2, $service->efektifProdi($this->prodiTi, $gelombang)['daya_tampung']);
        $this->assertSame(3, $service->kuotaGelombangEfektif($gelombang));

        // Buat 4 pendaftar dalam mode manual agar tidak terkena batas kuota standar.
        $this->aturPengaturanPmb(['mode_kuota' => 'manual']);
        $jalur = $this->buatJalur();

        $calon = collect();
        foreach ([90, 80, 70, 60] as $i => $skor) {
            $pendaftaran = $this->buatPendaftaran($gelombang, $jalur, $this->prodiTi, null, [
                'nama' => 'Calon Standar '.$i,
                'email' => 'standar'.$i.'@uji.test',
            ]);
            $service->verifikasi($pendaftaran);
            $service->simpanSkor($pendaftaran, $skor, $skor);
            $calon->push($pendaftaran);
        }

        // Kembali ke mode standar, lalu hitung peringkat dan tetapkan status.
        $this->aturPengaturanPmb(['mode_kuota' => 'standar']);
        $service->hitungPeringkat($gelombang);
        $service->tetapkanStatus($gelombang);

        $this->assertSame('lulus', $calon[0]->fresh()->status);
        $this->assertSame('lulus', $calon[1]->fresh()->status);
        $this->assertSame('cadangan', $calon[2]->fresh()->status);
        $this->assertSame('tidak_lulus', $calon[3]->fresh()->status);
        $this->assertNotNull($calon[0]->fresh()->kode_daftar_ulang);
    }

    public function test_mode_standar_dan_override_per_prodi_dapat_menimpa_nilai_standar(): void
    {
        $this->aturPengaturanPmb(['mode_kuota' => 'standar', 'rasio_dosen_mahasiswa' => 30]);
        $this->buatDosen($this->prodiTi, '0512038501');

        $gelombang = $this->buatGelombang(['kuota' => 50, 'daya_tampung' => 5, 'pakai_standar' => true]);
        $service = app(PmbService::class);

        $this->assertSame(30, $service->efektifProdi($this->prodiTi, $gelombang)['daya_tampung']);
        $this->assertSame(36, $service->kuotaGelombangEfektif($gelombang));

        KuotaPmbProdi::create([
            'prodi_id' => $this->prodiTi->id,
            'daya_tampung' => 5,
            'kuota' => 7,
        ]);

        $efektif = $service->efektifProdi($this->prodiTi, $gelombang);
        $this->assertSame(5, $efektif['daya_tampung']);
        $this->assertSame(7, $efektif['kuota']);
        $this->assertSame(7, $service->kuotaGelombangEfektif($gelombang));
    }

    public function test_mode_manual_memakai_kuota_dan_daya_tampung_gelombang(): void
    {
        $this->aturPengaturanPmb(['mode_kuota' => 'manual', 'rasio_dosen_mahasiswa' => 30]);
        $this->buatDosen($this->prodiTi, '0512038501');

        $gelombang = $this->buatGelombang(['kuota' => 4, 'daya_tampung' => 2, 'pakai_standar' => true]);
        $service = app(PmbService::class);

        $this->assertSame(2, $service->efektifProdi($this->prodiTi, $gelombang)['daya_tampung']);
        $this->assertSame(4, $service->kuotaGelombangEfektif($gelombang));
        $this->assertNull($service->efektifProdi($this->prodiTi, $gelombang)['kuota']);
    }

    public function test_admin_pmb_dapat_mengubah_mode_dan_override_kuota_prodi(): void
    {
        $this->actingAs($this->admin)
            ->put(route('pmb.pengaturan.update'), [
                'bobot_rapor' => 40,
                'bobot_tes' => 60,
                'mode_kuota' => 'manual',
                'rasio_dosen_mahasiswa' => 25,
                'persen_cadangan' => 20,
                'kuota_prodi' => [
                    $this->prodiTi->id => ['daya_tampung' => 10, 'kuota' => 12],
                ],
                'daftar_ulang_mulai' => today()->toDateString(),
                'daftar_ulang_selesai' => today()->addDays(5)->toDateString(),
                'biaya_daftar_ulang' => 500000,
            ])
            ->assertRedirect(route('pmb.pengaturan.edit'))
            ->assertSessionHasNoErrors();

        $pengaturan = PengaturanPmb::aktif()->fresh();
        $this->assertSame('manual', $pengaturan->mode_kuota);
        $this->assertSame(25, $pengaturan->rasio_dosen_mahasiswa);
        $this->assertDatabaseHas('kuota_pmb_prodi', [
            'prodi_id' => $this->prodiTi->id,
            'daya_tampung' => 10,
            'kuota' => 12,
        ]);

        $this->actingAs($this->admin)
            ->get(route('pmb.pengaturan.edit'))
            ->assertOk()
            ->assertSee('Mode Kuota')
            ->assertSee('Override Daya Tampung');

        // Kosongkan override menghapus baris override.
        $this->actingAs($this->admin)
            ->put(route('pmb.pengaturan.update'), [
                'bobot_rapor' => 40,
                'bobot_tes' => 60,
                'mode_kuota' => 'standar',
                'rasio_dosen_mahasiswa' => 30,
                'persen_cadangan' => 20,
                'kuota_prodi' => [
                    $this->prodiTi->id => ['daya_tampung' => '', 'kuota' => ''],
                ],
                'daftar_ulang_mulai' => today()->toDateString(),
                'daftar_ulang_selesai' => today()->addDays(5)->toDateString(),
                'biaya_daftar_ulang' => 500000,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('kuota_pmb_prodi', ['prodi_id' => $this->prodiTi->id]);
    }

    public function test_kode_daftar_ulang_tampil_dan_verifikasi_otomatis_mencatat_keuangan(): void
    {
        $jalur = $this->buatJalur();
        $gelombang = $this->buatGelombang(['tahun' => 2026, 'kuota' => 50, 'daya_tampung' => 5]);
        $pendaftaran = $this->buatPendaftaranLulus($gelombang, $jalur, $this->prodiTi, 85, 90, [
            'nama' => 'Siti Aminah',
            'email' => 'siti.kode@uji.test',
            'tanggal_lahir' => '2008-05-15',
            'jenis_kelamin' => 'P',
        ]);

        $kode = $pendaftaran->kode_daftar_ulang;
        $this->assertNotNull($kode);
        $this->assertStringStartsWith('DU-', $kode);
        $this->assertSame('PMB-2026-01-0001', $pendaftaran->nomor_pendaftaran);

        // Kode dapat dilihat dan dicetak di halaman status publik.
        $this->get(route('pmb.publik.status', [
            'nomor_pendaftaran' => $pendaftaran->nomor_pendaftaran,
            'tanggal_lahir' => '2008-05-15',
        ]))
            ->assertOk()
            ->assertSee($kode)
            ->assertSee('Kode Daftar Ulang')
            ->assertSee('Cetak Kartu Daftar Ulang');

        // Verifikasi otomatis dengan kode valid.
        $this->post(route('pmb.publik.daftar-ulang'), [
            'nomor_pendaftaran' => $pendaftaran->nomor_pendaftaran,
            'tanggal_lahir' => '2008-05-15',
            'kode_daftar_ulang' => $kode,
        ])->assertSessionHasNoErrors();

        $pendaftaran->refresh();
        $this->assertSame('daftar_ulang', $pendaftaran->status);
        $this->assertSame('lunas', $pendaftaran->status_pembayaran);
        $this->assertSame('2026TI001', $pendaftaran->nim);
        $this->assertNotNull($pendaftaran->mahasiswa_id);
        $this->assertNull($pendaftaran->diverifikasi_oleh_id);

        $mahasiswa = Mahasiswa::findOrFail($pendaftaran->mahasiswa_id);
        $akun = User::where('email', 'siti.kode@uji.test')->firstOrFail();
        $this->assertTrue($akun->hasRole('mahasiswa'));
        $this->assertTrue(Hash::check('15052008', $akun->password));

        // Tercatat di modul keuangan: tagihan dan pembayaran daftar ulang lunas.
        $jenis = JenisTagihan::where('kode', 'DAFTAR_ULANG')->firstOrFail();
        $tagihan = Tagihan::where('mahasiswa_id', $mahasiswa->id)->firstOrFail();
        $this->assertSame($jenis->id, $tagihan->jenis_tagihan_id);
        $this->assertEquals(500000, (float) $tagihan->nominal);
        $this->assertSame('lunas', $tagihan->status);

        $pembayaran = Pembayaran::where('tagihan_id', $tagihan->id)->firstOrFail();
        $this->assertEquals(500000, (float) $pembayaran->nominal);
        $this->assertSame('terverifikasi', $pembayaran->status);
        $this->assertSame($kode, $pembayaran->nomor_referensi);
        $this->assertNotNull($pembayaran->kuitansi);

        // Halaman status setelah daftar ulang menampilkan NIM.
        $this->get(route('pmb.publik.status', [
            'nomor_pendaftaran' => $pendaftaran->nomor_pendaftaran,
            'tanggal_lahir' => '2008-05-15',
        ]))->assertOk()->assertSee('2026TI001');
    }

    public function test_kode_daftar_ulang_salah_ditolak(): void
    {
        $jalur = $this->buatJalur();
        $gelombang = $this->buatGelombang(['tahun' => 2026, 'kuota' => 50, 'daya_tampung' => 5]);
        $pendaftaran = $this->buatPendaftaranLulus($gelombang, $jalur, $this->prodiTi);

        $this->post(route('pmb.publik.daftar-ulang'), [
            'nomor_pendaftaran' => $pendaftaran->nomor_pendaftaran,
            'tanggal_lahir' => '2008-05-15',
            'kode_daftar_ulang' => 'DU-SALAH000',
        ])->assertSessionHasErrors('kode_daftar_ulang');

        $this->assertSame('lulus', $pendaftaran->fresh()->status);
        $this->assertSame(0, Mahasiswa::count());
        $this->assertSame(0, Tagihan::count());
    }

    public function test_admin_tetap_dapat_verifikasi_manual_dan_kode_dibuat_saat_status_lulus(): void
    {
        $jalur = $this->buatJalur();
        $gelombang = $this->buatGelombang(['tahun' => 2026, 'kuota' => 50, 'daya_tampung' => 5]);
        $pendaftaran = $this->buatPendaftaran($gelombang, $jalur, $this->prodiTi, null, [
            'nama' => 'Calon Manual',
            'email' => 'manual@uji.test',
        ]);

        $service = app(PmbService::class);
        $service->verifikasi($pendaftaran);
        $service->simpanSkor($pendaftaran, 80, 80);
        $pendaftaran->refresh();
        $this->assertNull($pendaftaran->kode_daftar_ulang);

        $this->actingAs($this->admin)
            ->post(route('pmb.pendaftaran.status', $pendaftaran), ['status' => 'lulus'])
            ->assertSessionHasNoErrors();

        $pendaftaran->refresh();
        $this->assertSame('lulus', $pendaftaran->status);
        $this->assertNotNull($pendaftaran->kode_daftar_ulang);

        $this->actingAs($this->admin)
            ->post(route('pmb.pendaftaran.daftar-ulang', $pendaftaran))
            ->assertSessionHasNoErrors();

        $pendaftaran->refresh();
        $this->assertSame('daftar_ulang', $pendaftaran->status);
        $this->assertSame($this->admin->id, $pendaftaran->diverifikasi_oleh_id);
        $this->assertSame('2026TI001', $pendaftaran->nim);
        $this->assertSame(1, Tagihan::count());
        $this->assertSame(1, Pembayaran::count());
    }

    public function test_fondasi_spmi_dan_ami_terhubung_ke_prodi_dan_akreditasi(): void
    {
        $akreditasi = $this->buatAkreditasiProdi($this->prodiTi, ['peringkat' => 'Unggul']);

        $dokumen = SpmiDokumen::create([
            'prodi_id' => $this->prodiTi->id,
            'akreditasi_prodi_id' => $akreditasi->id,
            'judul' => 'Standar Mutu Pembelajaran',
            'jenis' => 'standar',
            'tahun' => 2026,
            'status' => 'berlaku',
        ]);

        $audit = AmiAudit::create([
            'prodi_id' => $this->prodiTi->id,
            'akreditasi_prodi_id' => $akreditasi->id,
            'nama' => 'AMI Prodi TI 2026',
            'tahun' => 2026,
            'tanggal_mulai' => today()->toDateString(),
            'tanggal_selesai' => today()->addDays(3)->toDateString(),
            'status' => 'direncanakan',
        ]);

        $this->assertSame(1, $this->prodiTi->spmiDokumen()->count());
        $this->assertSame(1, $this->prodiTi->amiAudit()->count());
        $this->assertSame(1, $akreditasi->spmiDokumen()->count());
        $this->assertSame(1, $akreditasi->amiAudit()->count());
        $this->assertSame('Standar', $dokumen->label_jenis);
        $this->assertSame('Direncanakan', $audit->label_status);

        $this->get(route('spmi.index'))->assertRedirect(route('login'));
        $this->get(route('ami.index'))->assertRedirect(route('login'));

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('SPMI')
            ->assertSee('AMI');

        $this->actingAs($this->admin)
            ->get(route('spmi.index'))
            ->assertOk()
            ->assertSee('SPMI')
            ->assertSee('Standar Mutu Pembelajaran')
            ->assertSee('Unggul');

        $this->actingAs($this->admin)
            ->get(route('ami.index'))
            ->assertOk()
            ->assertSee('AMI Prodi TI 2026')
            ->assertSee('Direncanakan');
    }
}
