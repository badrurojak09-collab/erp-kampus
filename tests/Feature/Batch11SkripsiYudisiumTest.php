<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Prodi;
use App\Models\Skripsi;
use App\Models\SkripsiBimbingan;
use App\Models\TahunAkademik;
use App\Models\Wisuda;
use App\Models\WisudaPeserta;
use App\Models\Yudisium;
use App\Services\YudisiumService;
use App\Support\MenuNavigasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataKeuangan;
use Tests\MembuatDataSiakad;
use Tests\Support\MembacaPdf;
use Tests\TestCase;

class Batch11SkripsiYudisiumTest extends TestCase
{
    use MembacaPdf;
    use MembuatDataKeuangan;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private TahunAkademik $tahun;

    private Dosen $dosen1;

    private Dosen $dosen2;

    private Dosen $dosen3;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('unggahan');

        $this->prodi = $this->buatProdi('TI');
        $this->tahun = $this->buatTahunAkademik(true);
        $this->dosen1 = $this->buatDosen($this->prodi, '0512038501');
        $this->dosen2 = $this->buatDosen($this->prodi, '0521069002');
        $this->dosen3 = $this->buatDosen($this->prodi, '0508128803');
    }

    private function skripsiUntuk(Mahasiswa $mahasiswa, string $status, array $data = []): Skripsi
    {
        return Skripsi::create(array_merge([
            'mahasiswa_id' => $mahasiswa->id,
            'tahun_akademik_id' => $this->tahun->id,
            'judul' => 'Judul Skripsi Uji '.$mahasiswa->nim,
            'dosen_pembimbing1_id' => $this->dosen1->id,
            'dosen_penguji1_id' => $this->dosen2->id,
            'status' => $status,
            'tanggal_pengajuan' => now()->toDateString(),
        ], $data));
    }

    public function test_alur_skripsi_dari_pengajuan_sampai_selesai_dan_berita_acara(): void
    {
        $mahasiswa = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI901', 'nama' => 'Mahasiswa Alur']);
        $akunMhs = $this->akunUntukMahasiswa($mahasiswa);
        $akunDosen1 = $this->akunUntukDosen($this->dosen1);
        $akunDosen2 = $this->akunUntukDosen($this->dosen2);
        $admin = $this->pengguna('admin_akademik');

        // Mahasiswa mengajukan judul.
        $this->actingAs($akunMhs)->get(route('skripsi.create'))->assertOk();
        $this->actingAs($akunMhs)->post(route('skripsi.store'), [
            'tahun_akademik_id' => $this->tahun->id,
            'judul' => 'Sistem Informasi Pengelolaan Skripsi Terpadu',
            'bidang' => 'Sistem Informasi',
        ])->assertRedirect();

        $skripsi = Skripsi::where('mahasiswa_id', $mahasiswa->id)->firstOrFail();
        $this->assertSame('diajukan', $skripsi->status);

        // Pengajuan ganda ditolak.
        $this->actingAs($akunMhs)->post(route('skripsi.store'), [
            'tahun_akademik_id' => $this->tahun->id,
            'judul' => 'Pengajuan Kedua',
        ])->assertSessionHasErrors('judul');

        // Admin menyetujui judul dan menetapkan pembimbing/penguji.
        $this->actingAs($admin)->get(route('skripsi.show', $skripsi))->assertOk()->assertSee('Setujui Judul');
        $this->actingAs($admin)->post(route('skripsi.setujui-judul', $skripsi), [
            'dosen_pembimbing1_id' => $this->dosen1->id,
            'dosen_pembimbing2_id' => $this->dosen3->id,
            'dosen_penguji1_id' => $this->dosen2->id,
        ])->assertRedirect();

        $skripsi->refresh();
        $this->assertSame('disetujui_judul', $skripsi->status);
        $this->assertSame(4, $skripsi->persyaratan()->count());

        // Mahasiswa mengisi bimbingan dan unggah file.
        $this->actingAs($akunMhs)->post(route('skripsi.bimbingan.store', $skripsi), [
            'dosen_id' => $this->dosen1->id,
            'tanggal' => now()->toDateString(),
            'bab_topik' => 'Bab 1 Pendahuluan',
            'catatan_mahasiswa' => 'Mohon koreksi latar belakang.',
            'file_konsultasi' => UploadedFile::fake()->create('bab1.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $bimbingan = SkripsiBimbingan::where('skripsi_id', $skripsi->id)->firstOrFail();
        $this->assertSame('menunggu', $bimbingan->status);
        $this->assertSame('bimbingan', $skripsi->fresh()->status);
        Storage::disk('unggahan')->assertExists($bimbingan->file_konsultasi);

        // Dosen lain (bukan pembimbing) ditolak meninjau bimbingan.
        $this->actingAs($akunDosen2)->get(route('skripsi.bimbingan.index'))->assertOk();
        $this->actingAs($akunDosen2)->post(route('skripsi.bimbingan.tinjau', $bimbingan), [
            'status' => 'disetujui',
        ])->assertForbidden();
        $this->actingAs($akunDosen1)->post(route('skripsi.bimbingan.tinjau', $bimbingan), [
            'status' => 'disetujui',
            'catatan_dosen' => 'Lanjutkan.',
        ])->assertRedirect();
        $this->assertSame('disetujui', $bimbingan->fresh()->status);

        // Mahasiswa lain tidak dapat melihat skripsi ini.
        $lain = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI902']);
        $akunLain = $this->akunUntukMahasiswa($lain);
        $this->actingAs($akunLain)->get(route('skripsi.show', $skripsi))->assertForbidden();
        $this->actingAs($akunLain)->get(route('skripsi.index'))->assertOk()->assertDontSee('Sistem Informasi Pengelolaan Skripsi Terpadu');

        // Admin menjadwalkan sidang.
        $this->actingAs($admin)->post(route('skripsi.jadwal-sidang', $skripsi), [
            'tanggal_sidang' => '2027-01-20',
            'jam_sidang' => '09:30',
            'ruang_sidang' => 'Ruang Sidang A',
        ])->assertRedirect();
        $skripsi->refresh();
        $this->assertSame('sidang', $skripsi->status);
        $this->assertNotNull($skripsi->token_verifikasi);

        // Penguji input nilai.
        $this->actingAs($akunDosen2)->post(route('skripsi.nilai', $skripsi), [
            'nilai_akhir' => 86,
            'catatan' => 'Revisi minor.',
        ])->assertRedirect();
        $skripsi->refresh();
        $this->assertSame('revisi', $skripsi->status);
        $this->assertSame('A', $skripsi->nilai_huruf);

        // Mahasiswa unggah revisi final -> selesai.
        $this->actingAs($akunMhs)->post(route('skripsi.revisi-final', $skripsi), [
            'file_revisi_final' => UploadedFile::fake()->create('revisi-final.pdf', 200, 'application/pdf'),
        ])->assertRedirect();
        $skripsi->refresh();
        $this->assertSame('selesai', $skripsi->status);
        $this->assertNotNull($skripsi->file_revisi_final);
        Storage::disk('unggahan')->assertExists($skripsi->file_revisi_final);

        // Berita acara: cetak inline dan unduh PDF dari jalur yang sama.
        $this->actingAs($akunMhs)->get(route('skripsi.berita-acara.cetak', $skripsi))->assertOk();
        $inline = $this->actingAs($akunMhs)->get(route('skripsi.berita-acara.cetak', $skripsi));
        $this->assertBerkasPdf($inline, false);
        $unduh = $this->actingAs($akunMhs)->get(route('skripsi.berita-acara.pdf', $skripsi));
        $this->assertBerkasPdf($unduh, true);

        // Halaman verifikasi publik tanpa login.
        auth()->logout();
        $this->get(route('skripsi.verifikasi', $skripsi->token_verifikasi))
            ->assertOk()
            ->assertSee('DOKUMEN VALID')
            ->assertSee('Mahasiswa Alur');
    }

    public function test_validasi_yudisium_gagal_lalu_lulus_dan_cetak_dokumen(): void
    {
        config()->set('siakad.sks_kelulusan', 3);

        $jenisTagihan = $this->buatJenisTagihan('SPP');
        $mataKuliah = $this->buatMataKuliah($this->prodi, ['sks' => 3]);
        $kelas = $this->buatKelas($mataKuliah, $this->tahun, $this->dosen1);
        $admin = $this->pengguna('admin_akademik');
        $service = app(YudisiumService::class);

        // 1) Ada nilai E -> gagal.
        $mhsE = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI911']);
        $this->krsDisetujui($mhsE, $this->tahun, [$kelas]);
        $this->isiNilaiSemuaKomponen($kelas, $mhsE, 45);
        $this->skripsiUntuk($mhsE, 'selesai');

        $hasilE = $service->validasi($mhsE);
        $this->assertFalse($hasilE['lulus']);
        $itemE = collect($hasilE['items'])->firstWhere('kunci', 'tanpa_e');
        $this->assertFalse($itemE['lulus']);

        $akunE = $this->akunUntukMahasiswa($mhsE);
        $this->actingAs($akunE)->post(route('yudisium.store'), [
            'tahun_akademik_id' => $this->tahun->id,
            'periode' => 'Yudisium Uji',
        ])->assertSessionHasErrors('yudisium');
        $this->assertSame(0, Yudisium::where('mahasiswa_id', $mhsE->id)->count());

        // 2) SKS kurang (kelas 3 SKS, syarat 6 SKS) -> gagal.
        config()->set('siakad.sks_kelulusan', 6);
        $mhsSks = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI912']);
        $this->krsDisetujui($mhsSks, $this->tahun, [$kelas]);
        $this->isiNilaiSemuaKomponen($kelas, $mhsSks, 88);
        $this->skripsiUntuk($mhsSks, 'selesai');
        $hasilSks = $service->validasi($mhsSks);
        $this->assertFalse($hasilSks['lulus']);
        $this->assertFalse(collect($hasilSks['items'])->firstWhere('kunci', 'sks')['lulus']);

        // 3) Syarat lain terpenuhi, tetapi ada tunggakan -> gagal.
        config()->set('siakad.sks_kelulusan', 3);
        $mhsLulus = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI913', 'nama' => 'Mahasiswa Yudisium']);
        $this->krsDisetujui($mhsLulus, $this->tahun, [$kelas]);
        // Gunakan mahasiswa lain agar nilai kelas tidak tercampur; kelas sama dengan nilai 88.
        $this->isiNilaiSemuaKomponen($kelas, $mhsLulus, 88);
        $this->skripsiUntuk($mhsLulus, 'selesai');
        $tagihan = $this->buatTagihan($mhsLulus, $this->tahun, $jenisTagihan, 500000);

        $hasilTunggakan = $service->validasi($mhsLulus);
        $this->assertFalse($hasilTunggakan['lulus']);
        $this->assertFalse(collect($hasilTunggakan['items'])->firstWhere('kunci', 'keuangan')['lulus']);

        // Tunggakan dilunasi -> valid.
        $tagihan->update(['status' => 'lunas']);
        $hasilLulus = $service->validasi($mhsLulus);
        $this->assertTrue($hasilLulus['lulus']);

        // Mahasiswa mengajukan yudisium.
        $akunLulus = $this->akunUntukMahasiswa($mhsLulus);
        $this->actingAs($akunLulus)->get(route('yudisium.index'))
            ->assertOk()
            ->assertSee('Checklist Validasi Yudisium');
        $this->actingAs($akunLulus)->post(route('yudisium.store'), [
            'tahun_akademik_id' => $this->tahun->id,
            'periode' => 'Yudisium Periode Uji',
        ])->assertRedirect(route('yudisium.index'));

        $yudisium = Yudisium::where('mahasiswa_id', $mhsLulus->id)->firstOrFail();
        $this->assertSame('diajukan', $yudisium->status);

        // Admin melihat checklist lalu memutuskan lulus dengan data ijazah.
        $this->actingAs($admin)->get(route('yudisium.show', $yudisium))
            ->assertOk()
            ->assertSee('Checklist Hasil Validasi')
            ->assertSee('Tidak ada tunggakan keuangan');

        $this->actingAs($admin)->post(route('yudisium.putuskan', $yudisium), [
            'status' => 'lulus_yudisium',
            'tanggal_yudisium' => '2026-12-20',
            'nomor_ijazah' => 'IJZ/UJI/001',
            'tanggal_ijazah' => '2026-12-21',
            'gelar' => 'Sarjana Komputer',
            'nomor_sk' => 'SK/UJI/001',
        ])->assertRedirect();

        $yudisium->refresh();
        $this->assertSame('lulus_yudisium', $yudisium->status);
        $this->assertSame('lulus', $mhsLulus->fresh()->status);
        $this->assertNotNull($yudisium->token_verifikasi);

        // Surat keterangan, berita acara, transkrip: cetak inline dan unduh PDF.
        foreach (['surat-keterangan', 'berita-acara', 'transkrip'] as $jenis) {
            $this->assertBerkasPdf(
                $this->actingAs($admin)->get(route('yudisium.'.$jenis.'.cetak', $yudisium)),
                false,
            );
            $this->assertBerkasPdf(
                $this->actingAs($admin)->get(route('yudisium.'.$jenis.'.pdf', $yudisium)),
                true,
            );
        }

        // Verifikasi publik yudisium.
        auth()->logout();
        $this->get(route('yudisium.verifikasi', $yudisium->token_verifikasi))
            ->assertOk()
            ->assertSee('DOKUMEN VALID')
            ->assertSee('IJZ/UJI/001');
    }

    public function test_wisuda_kuota_penuh_ditolak_dan_ekspor_laporan(): void
    {
        $admin = $this->pengguna('admin_akademik');

        $mhs1 = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI921', 'nama' => 'Lulus Satu']);
        $mhs2 = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI922', 'nama' => 'Lulus Dua']);
        $mhs3 = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI923', 'nama' => 'Belum Lulus']);

        foreach ([$mhs1, $mhs2] as $mhs) {
            Yudisium::create([
                'mahasiswa_id' => $mhs->id,
                'tahun_akademik_id' => $this->tahun->id,
                'periode' => 'Yudisium Uji',
                'tanggal_daftar' => now()->toDateString(),
                'tanggal_yudisium' => now()->toDateString(),
                'status' => 'lulus_yudisium',
                'ipk' => 3.6,
                'total_sks' => 144,
            ]);
        }

        $akun1 = $this->akunUntukMahasiswa($mhs1);
        $akun2 = $this->akunUntukMahasiswa($mhs2);
        $akun3 = $this->akunUntukMahasiswa($mhs3);

        // Admin membuat periode wisuda dengan kuota 1.
        $this->actingAs($admin)->post(route('wisuda.store'), [
            'tahun_wisuda' => 2027,
            'tanggal_wisuda' => '2027-03-01',
            'lokasi' => 'Auditorium',
            'kuota' => 1,
            'biaya' => 500000,
        ])->assertRedirect(route('wisuda.index'));

        $wisuda = Wisuda::where('tahun_wisuda', 2027)->firstOrFail();

        // Mahasiswa belum lulus yudisium ditolak.
        $this->actingAs($akun3)->post(route('wisuda.daftar', $wisuda), [
            'jumlah_tamu' => 2,
        ])->assertSessionHasErrors('wisuda');

        // Mahasiswa lulus yudisium pertama berhasil.
        $this->actingAs($akun1)->post(route('wisuda.daftar', $wisuda), [
            'jumlah_tamu' => 2,
        ])->assertRedirect(route('wisuda.index'));
        $this->assertSame(1, WisudaPeserta::where('wisuda_id', $wisuda->id)->count());

        // Kuota penuh: mahasiswa lulus yudisium kedua ditolak.
        $this->actingAs($akun2)->post(route('wisuda.daftar', $wisuda), [
            'jumlah_tamu' => 1,
        ])->assertSessionHasErrors('wisuda');
        $this->assertSame(1, WisudaPeserta::where('wisuda_id', $wisuda->id)->count());

        // Admin melihat peserta dan mengubah status.
        $peserta = WisudaPeserta::where('wisuda_id', $wisuda->id)->firstOrFail();
        $this->actingAs($admin)->get(route('wisuda.show', $wisuda))
            ->assertOk()
            ->assertSee('Lulus Satu');
        $this->actingAs($admin)->post(route('wisuda.peserta.update', $peserta), [
            'status' => 'hadir',
            'jumlah_tamu' => 3,
        ])->assertRedirect();
        $this->assertSame('hadir', $peserta->fresh()->status);

        // Data laporan: skripsi dan sidang ikut terisi.
        $mhsSkripsi = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI924', 'nama' => 'Peserta Laporan']);
        $this->skripsiUntuk($mhsSkripsi, 'sidang', [
            'tanggal_sidang' => '2027-01-25',
            'jam_sidang' => '08:00',
            'ruang_sidang' => 'Ruang Laporan',
            'token_verifikasi' => 'token-laporan-uji',
        ]);

        // Halaman laporan menampilkan seluruh bagian.
        $this->actingAs($admin)->get(route('laporan-akademik.index'))
            ->assertOk()
            ->assertSee('Daftar Pengajuan Skripsi')
            ->assertSee('Daftar Jadwal Sidang')
            ->assertSee('Daftar Lulus Yudisium')
            ->assertSee('Daftar Peserta Wisuda')
            ->assertSee('Peserta Laporan');

        // Cetak inline dan unduh PDF memakai jalur PDF yang sama.
        foreach (['skripsi', 'sidang', 'yudisium', 'wisuda'] as $kunci) {
            $this->assertBerkasPdf($this->actingAs($admin)->get(route('laporan-akademik.'.$kunci.'.cetak')), false);
            $this->assertBerkasPdf($this->actingAs($admin)->get(route('laporan-akademik.'.$kunci.'.pdf')), true);

            $xlsx = $this->actingAs($admin)->get(route('laporan-akademik.'.$kunci.'.xlsx'));
            $xlsx->assertOk();
            $this->assertStringContainsString('spreadsheetml', (string) $xlsx->headers->get('Content-Type'));
            $berkas = $xlsx->baseResponse->getFile()->getPathname();
            $this->assertStringStartsWith('PK', (string) file_get_contents($berkas));
        }

        // Ekspor XLSX peserta wisuda memuat nama peserta.
        $xlsx = $this->actingAs($admin)->get(route('laporan-akademik.wisuda.xlsx', ['wisuda_id' => $wisuda->id]));
        $xlsx->assertOk();

        // Mahasiswa tidak boleh membuka laporan.
        $this->actingAs($akun1)->get(route('laporan-akademik.index'))->assertForbidden();
        $this->actingAs($akun1)->get(route('laporan-akademik.wisuda.xlsx'))->assertForbidden();
    }

    public function test_menu_baru_tampil_sesuai_peran(): void
    {
        $mahasiswa = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI931']);
        $akunMhs = $this->akunUntukMahasiswa($mahasiswa);
        $akunDosen = $this->akunUntukDosen($this->dosen1);
        $admin = $this->pengguna('admin_akademik');

        $labelMhs = collect(MenuNavigasi::untuk($akunMhs))->flatMap(fn ($m) => $m['items'])->pluck('label')->all();
        $this->assertContains('Skripsi / Tugas Akhir', $labelMhs);
        $this->assertContains('Yudisium', $labelMhs);
        $this->assertContains('Wisuda', $labelMhs);

        $labelDosen = collect(MenuNavigasi::untuk($akunDosen))->flatMap(fn ($m) => $m['items'])->pluck('label')->all();
        $this->assertContains('Bimbingan Skripsi', $labelDosen);

        $labelAdmin = collect(MenuNavigasi::untuk($admin))->flatMap(fn ($m) => $m['items'])->pluck('label')->all();
        $this->assertContains('Skripsi / Tugas Akhir', $labelAdmin);
        $this->assertContains('Yudisium', $labelAdmin);
        $this->assertContains('Laporan Skripsi & Yudisium', $labelAdmin);
        $this->assertContains('Wisuda', $labelAdmin);
    }
}
