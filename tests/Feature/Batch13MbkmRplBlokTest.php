<?php

namespace Tests\Feature;

use App\Models\BlokAkademik;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\MbkmAktivitas;
use App\Models\MbkmKonversi;
use App\Models\MbkmPendaftar;
use App\Models\MbkmProgram;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\RplPengajuan;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\PenilaianService;
use App\Support\MenuNavigasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataSiakad;
use Tests\Support\MembacaPdf;
use Tests\TestCase;

class Batch13MbkmRplBlokTest extends TestCase
{
    use MembacaPdf;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private TahunAkademik $tahun;

    private Dosen $dosen;

    private Dosen $dosenLain;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('unggahan');

        $this->prodi = $this->buatProdi('TI');
        $this->tahun = $this->buatTahunAkademik(true);
        $this->dosen = $this->buatDosen($this->prodi, '0512038501');
        $this->dosenLain = $this->buatDosen($this->prodi, '0521069002');
        $this->admin = $this->pengguna('admin_akademik');
    }

    private function buatProgram(array $data = []): MbkmProgram
    {
        return MbkmProgram::create(array_merge([
            'nama' => 'Magang Uji',
            'jenis' => 'magang',
            'mitra' => 'PT Uji',
            'tahun_akademik_id' => $this->tahun->id,
            'semester' => 'ganjil',
            'sks_akui' => 6,
            'kuota' => 2,
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonth()->toDateString(),
            'status' => 'buka',
        ], $data));
    }

    public function test_alur_mbkm_sampai_nilai_masuk_khs_dan_dokumen(): void
    {
        $mahasiswa = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI911', 'nama' => 'Peserta MBKM']);
        $akun = $this->akunUntukMahasiswa($mahasiswa);
        $akunDosen = $this->akunUntukDosen($this->dosen);
        $mahasiswaLain = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI912']);
        $akunLain = $this->akunUntukMahasiswa($mahasiswaLain);
        $mataKuliah = $this->buatMataKuliah($this->prodi, ['kode' => 'MB101', 'nama' => 'Magang Industri', 'sks' => 4]);
        $this->buatKelas($mataKuliah, $this->tahun, $this->dosen);

        // Admin membuat program lewat formulir.
        $this->actingAs($this->admin)->get(route('mbkm.program.create'))->assertOk();
        $this->actingAs($this->admin)->post(route('mbkm.program.store'), [
            'nama' => 'Magang Industri Uji',
            'jenis' => 'magang',
            'mitra' => 'PT Contoh',
            'tahun_akademik_id' => $this->tahun->id,
            'semester' => 'ganjil',
            'sks_akui' => 6,
            'kuota' => 2,
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonth()->toDateString(),
            'status' => 'buka',
        ])->assertRedirect(route('mbkm.index'));

        $program = MbkmProgram::where('nama', 'Magang Industri Uji')->firstOrFail();
        $this->actingAs($akun)->get(route('mbkm.index'))->assertOk()->assertSee('Magang Industri Uji');

        // Mahasiswa mendaftar.
        $this->actingAs($akun)->post(route('mbkm.daftar', $program))->assertRedirect();
        $pendaftar = MbkmPendaftar::firstOrFail();
        $this->assertSame('diajukan', $pendaftar->status);

        // Pendaftaran ganda ditolak.
        $this->actingAs($akun)->post(route('mbkm.daftar', $program))->assertSessionHasErrors('mbkm');

        // Mahasiswa lain tidak boleh membuka detail pendaftaran.
        $this->actingAs($akunLain)->get(route('mbkm.pendaftaran.show', $pendaftar))->assertForbidden();

        // Admin menerima dan menetapkan dosen pembimbing.
        $this->actingAs($this->admin)->post(route('mbkm.terima', $pendaftar), [
            'dosen_pembimbing_id' => $this->dosen->id,
        ])->assertRedirect();
        $pendaftar->refresh();
        $this->assertSame('diterima', $pendaftar->status);
        $this->assertNotNull($pendaftar->token_verifikasi);

        // Admin memulai kegiatan.
        $this->actingAs($this->admin)->post(route('mbkm.mulai', $pendaftar))->assertRedirect();
        $this->assertSame('berjalan', $pendaftar->fresh()->status);

        // Mahasiswa mengisi aktivitas dan dosen memberi catatan.
        $this->actingAs($akun)->post(route('mbkm.aktivitas.store', $pendaftar), [
            'tanggal' => now()->toDateString(),
            'judul' => 'Laporan mingguan pertama',
            'deskripsi' => 'Mengerjakan modul awal.',
            'file_bukti' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ])->assertRedirect();
        $aktivitas = MbkmAktivitas::firstOrFail();
        $this->assertNotNull($aktivitas->file_bukti);
        $this->assertStringStartsWith('mbkm/', $aktivitas->file_bukti);
        Storage::disk('unggahan')->assertExists($aktivitas->file_bukti);

        $this->actingAs($akunDosen)->post(route('mbkm.aktivitas.catatan', $aktivitas), [
            'catatan_dosen' => 'Bagus, lanjutkan.',
        ])->assertRedirect();
        $this->assertSame('Bagus, lanjutkan.', $aktivitas->fresh()->catatan_dosen);

        // Admin menambah konversi, dosen mengisi nilai, admin mengesahkan.
        $this->actingAs($this->admin)->post(route('mbkm.konversi.store', $pendaftar), [
            'mata_kuliah_id' => $mataKuliah->id,
            'sks' => 4,
        ])->assertRedirect();
        $konversi = MbkmKonversi::firstOrFail();
        $this->assertSame('diajukan', $konversi->status);
        $this->assertNull($konversi->nilai_huruf);

        // Sahkan sebelum dinilai ditolak.
        $this->actingAs($this->admin)->post(route('mbkm.konversi.sahkan', $konversi))->assertSessionHasErrors('konversi');

        $this->actingAs($akunDosen)->post(route('mbkm.konversi.nilai', $konversi), [
            'nilai_angka' => 88,
        ])->assertRedirect();
        $konversi->refresh();
        $this->assertSame('A', $konversi->nilai_huruf);

        $this->actingAs($this->admin)->post(route('mbkm.konversi.sahkan', $konversi))->assertRedirect();
        $konversi->refresh();
        $this->assertSame('disetujui', $konversi->status);
        $this->assertSame($this->admin->id, $konversi->disahkan_oleh_id);
        $this->assertNotNull($konversi->disahkan_at);
        $this->assertSame('selesai', $pendaftar->fresh()->status);

        // Nilai masuk ke KHS dan transkrip lewat jalur PenilaianService yang sama.
        $penilaian = app(PenilaianService::class);
        $this->assertSame(4.0, $penilaian->ipk($mahasiswa));
        $this->assertSame(4, $penilaian->sksLulus($mahasiswa));
        $rekap = collect($penilaian->rekap($mahasiswa))->flatMap(fn (array $semester) => $semester['items']);
        $this->assertTrue($rekap->contains(fn (array $item) => $item['mata_kuliah']->kode === 'MB101' && $item['huruf'] === 'A' && $item['sumber'] === 'mbkm'));

        $this->actingAs($akun)->get(route('khs.index'))->assertOk()->assertSee('Magang Industri')->assertSee('MBKM')->assertSee('4,00');
        $this->actingAs($akun)->get(route('transkrip.index'))->assertOk()->assertSee('Magang Industri');
        $this->actingAs($akun)->get(route('mbkm.transkrip'))->assertOk()->assertSee('Magang Industri')->assertSee('A');

        // Surat keterangan: cetak inline, unduh PDF, dan verifikasi QR publik.
        $this->assertBerkasPdf($this->actingAs($akun)->get(route('mbkm.surat.cetak', $pendaftar)), false);
        $this->assertBerkasPdf($this->actingAs($this->admin)->get(route('mbkm.surat.pdf', $pendaftar)), true);

        auth()->logout();
        $this->get(route('mbkm.verifikasi', $pendaftar->token_verifikasi))
            ->assertOk()
            ->assertSee('DOKUMEN VALID')
            ->assertSee('Peserta MBKM');

        // Laporan MBKM per prodi dan ekspor XLSX.
        $this->actingAs($this->admin)->get(route('mbkm.laporan', ['prodi_id' => $this->prodi->id]))
            ->assertOk()
            ->assertSee('Peserta MBKM')
            ->assertSee('Magang Industri');

        $xlsx = $this->actingAs($this->admin)->get(route('mbkm.laporan.xlsx', ['prodi_id' => $this->prodi->id]));
        $xlsx->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $xlsx->headers->get('Content-Type'));
        $berkas = $xlsx->baseResponse->getFile()->getPathname();
        $this->assertStringStartsWith('PK', (string) file_get_contents($berkas));

        // Mahasiswa dan dosen tidak boleh membuka laporan.
        $this->actingAs($akun)->get(route('mbkm.laporan'))->assertForbidden();
        $this->actingAs($akunDosen)->get(route('mbkm.laporan.xlsx'))->assertForbidden();
    }

    public function test_alur_rpl_sampai_disetujui_dan_nilai_masuk_transkrip(): void
    {
        $mahasiswa = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI921', 'nama' => 'Peserta RPL']);
        $akun = $this->akunUntukMahasiswa($mahasiswa);
        $akunAsesor = $this->akunUntukDosen($this->dosen);
        $akunDosenLain = $this->akunUntukDosen($this->dosenLain);
        $mk1 = $this->buatMataKuliah($this->prodi, ['kode' => 'RPL101', 'nama' => 'Jaringan Komputer', 'sks' => 4]);
        $mk2 = $this->buatMataKuliah($this->prodi, ['kode' => 'RPL102', 'nama' => 'Basis Data Lanjut', 'sks' => 3]);

        // Mahasiswa mengajukan RPL dengan dua mata kuliah dan bukti.
        $this->actingAs($akun)->get(route('rpl.create'))->assertOk();
        $this->actingAs($akun)->post(route('rpl.store'), [
            'tanggal_pengajuan' => now()->toDateString(),
            'catatan' => 'Pengalaman kerja tiga tahun.',
            'items' => [
                [
                    'mata_kuliah_id' => $mk1->id,
                    'sks' => 4,
                    'dasar_usulan' => 'Sertifikat MTCNA',
                    'file_bukti' => UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
                ],
                [
                    'mata_kuliah_id' => $mk2->id,
                    'sks' => 3,
                    'dasar_usulan' => 'Portofolio proyek basis data',
                ],
            ],
        ])->assertRedirect();

        $pengajuan = RplPengajuan::firstOrFail();
        $this->assertSame('diajukan', $pengajuan->status);
        $this->assertNotNull($pengajuan->token_verifikasi);
        $this->assertSame(2, $pengajuan->mataKuliah()->count());
        $item1 = $pengajuan->mataKuliah()->where('mata_kuliah_id', $mk1->id)->firstOrFail();
        $item2 = $pengajuan->mataKuliah()->where('mata_kuliah_id', $mk2->id)->firstOrFail();
        $this->assertNotNull($item1->file_bukti);
        $this->assertStringStartsWith('rpl/', $item1->file_bukti);
        Storage::disk('unggahan')->assertExists($item1->file_bukti);

        // Pengajuan aktif ganda ditolak.
        $this->actingAs($akun)->post(route('rpl.store'), [
            'items' => [['mata_kuliah_id' => $mk1->id]],
        ])->assertSessionHasErrors('rpl');

        // Asesor belum ditetapkan: dosen tidak boleh menilai.
        $this->actingAs($akunAsesor)->post(route('rpl.nilai', $item1), [
            'nilai_angka' => 88,
            'rekomendasi' => 'lulus',
        ])->assertForbidden();

        // Admin menetapkan asesor.
        $this->actingAs($this->admin)->get(route('rpl.show', $pengajuan))->assertOk()->assertSee('Jaringan Komputer');
        $this->actingAs($this->admin)->post(route('rpl.asesor', $pengajuan), [
            'asesor_id' => $this->dosen->id,
        ])->assertRedirect();
        $pengajuan->refresh();
        $this->assertSame('verifikasi', $pengajuan->status);
        $this->assertSame($this->dosen->id, $item1->fresh()->asesor_id);

        // Dosen lain ditolak menilai.
        $this->actingAs($akunDosenLain)->post(route('rpl.nilai', $item1), [
            'nilai_angka' => 88,
            'rekomendasi' => 'lulus',
        ])->assertForbidden();

        // Asesor menilai kedua mata kuliah.
        $this->actingAs($akunAsesor)->post(route('rpl.nilai', $item1), [
            'nilai_angka' => 88,
            'rekomendasi' => 'lulus',
            'catatan' => 'Sesuai sertifikat.',
        ])->assertRedirect();
        $this->assertSame('A', $item1->fresh()->nilai_huruf);

        $this->actingAs($akunAsesor)->post(route('rpl.nilai', $item2), [
            'nilai_angka' => 78,
            'rekomendasi' => 'lulus',
        ])->assertRedirect();
        $this->assertSame('B', $item2->fresh()->nilai_huruf);
        $this->assertSame('dinilai', $pengajuan->fresh()->status);

        // Admin menyetujui.
        $this->actingAs($this->admin)->post(route('rpl.setujui', $pengajuan))->assertRedirect();
        $pengajuan->refresh();
        $this->assertSame('disetujui', $pengajuan->status);
        $this->assertSame($this->admin->id, $pengajuan->diproses_oleh_id);

        // Nilai disetujui masuk transkrip dan KHS lewat jalur yang sama.
        $penilaian = app(PenilaianService::class);
        $rekap = collect($penilaian->rekap($mahasiswa))->flatMap(fn (array $semester) => $semester['items']);
        $this->assertTrue($rekap->contains(fn (array $item) => $item['mata_kuliah']->kode === 'RPL101' && $item['huruf'] === 'A' && $item['sumber'] === 'rpl'));
        $this->assertTrue($rekap->contains(fn (array $item) => $item['mata_kuliah']->kode === 'RPL102' && $item['huruf'] === 'B'));
        $this->assertSame(7, $penilaian->sksLulus($mahasiswa));
        // (4*4 + 3*3) / 7 = 3.57
        $this->assertSame(3.57, $penilaian->ipk($mahasiswa));

        $this->actingAs($akun)->get(route('transkrip.index'))->assertOk()->assertSee('Jaringan Komputer')->assertSee('RPL')->assertSee('3,57');

        // Berita acara RPL: cetak inline, unduh PDF, dan verifikasi QR publik.
        $this->assertBerkasPdf($this->actingAs($akun)->get(route('rpl.berita-acara.cetak', $pengajuan)), false);
        $this->assertBerkasPdf($this->actingAs($this->admin)->get(route('rpl.berita-acara.pdf', $pengajuan)), true);

        auth()->logout();
        $this->get(route('rpl.verifikasi', $pengajuan->token_verifikasi))
            ->assertOk()
            ->assertSee('DOKUMEN VALID')
            ->assertSee('Peserta RPL');

        // Laporan RPL dan ekspor XLSX.
        $this->actingAs($this->admin)->get(route('rpl.laporan'))->assertOk()->assertSee('Peserta RPL')->assertSee('Jaringan Komputer');
        $xlsx = $this->actingAs($this->admin)->get(route('rpl.laporan.xlsx', ['prodi_id' => $this->prodi->id]));
        $xlsx->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $xlsx->headers->get('Content-Type'));
        $berkas = $xlsx->baseResponse->getFile()->getPathname();
        $this->assertStringStartsWith('PK', (string) file_get_contents($berkas));

        $this->actingAs($akunAsesor)->get(route('rpl.laporan'))->assertForbidden();
    }

    public function test_blok_membatasi_krs_dan_fallback_kalender_tetap_jalan(): void
    {
        $mahasiswa = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI931']);
        $akun = $this->akunUntukMahasiswa($mahasiswa);
        $mataKuliah = $this->buatMataKuliah($this->prodi, ['kode' => 'BLK101']);
        $kelas = $this->buatKelas($mataKuliah, $this->tahun, $this->dosen);

        // Aktifkan mode blok lewat pengaturan sistem.
        $this->actingAs($this->pengguna('super_admin'))->get(route('pengaturan-sistem.edit'))
            ->assertOk()->assertSee('Sistem Blok');
        PengaturanSistem::aktif()->update(['mode_blok' => 'blok_penuh']);

        // Admin membuat blok dengan masa KRS yang sudah lewat.
        $this->actingAs($this->admin)->get(route('blok-akademik.index'))->assertOk()->assertSee('Sistem Blok Akademik');
        $this->actingAs($this->admin)->post(route('blok-akademik.store'), [
            'nama' => 'Blok Uji',
            'tahun_akademik_id' => $this->tahun->id,
            'urutan' => 1,
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonth()->toDateString(),
            'tanggal_krs_mulai' => now()->subDays(10)->toDateTimeString(),
            'tanggal_krs_selesai' => now()->subDays(2)->toDateTimeString(),
            'tanggal_nilai_selesai' => now()->addMonth()->toDateString(),
        ])->assertRedirect(route('blok-akademik.index'));

        $blok = BlokAkademik::where('nama', 'Blok Uji')->firstOrFail();

        // Mahasiswa tanpa blok: tetap memakai kalender proses akademik (masa KRS terbuka).
        $this->tahun->update(['krs_mulai_at' => now()->subDay(), 'krs_selesai_at' => now()->addDay()]);
        $this->actingAs($akun)->post(route('krs.tambah'), ['kelas_id' => $kelas->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('krs_item', ['kelas_id' => $kelas->id]);
        $this->actingAs($akun)->delete(route('krs.hapus', $kelas->krsItem()->firstOrFail()))->assertRedirect();

        // Mahasiswa dengan blok di luar masa KRS blok ditolak.
        $mahasiswa->update(['blok_akademik_id' => $blok->id]);
        $akun->setRelation('mahasiswa', $mahasiswa->fresh());

        $this->actingAs($akun)->get(route('blok-akademik.index'))->assertOk()->assertSee('Blok Uji');
        $this->actingAs($akun)->post(route('krs.tambah'), ['kelas_id' => $kelas->id])
            ->assertSessionHasErrors('krs');
        $this->assertDatabaseMissing('krs_item', ['kelas_id' => $kelas->id]);

        $this->actingAs($akun)->get(route('krs.index'))->assertOk()->assertSee('Blok Uji')->assertSee('Di luar masa KRS');

        // Blok di buka: KRS diterima di dalam blok (walau kalender tahun akademik ditutup).
        $this->tahun->update(['krs_mulai_at' => now()->subDays(10), 'krs_selesai_at' => now()->subDays(5)]);
        $blok->update([
            'tanggal_krs_mulai' => now()->subDay(),
            'tanggal_krs_selesai' => now()->addDay(),
        ]);

        $this->actingAs($akun)->post(route('krs.tambah'), ['kelas_id' => $kelas->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('krs_item', ['kelas_id' => $kelas->id]);

        $this->actingAs($akun)->post(route('krs.ajukan'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('krs', ['mahasiswa_id' => $mahasiswa->id, 'status' => 'diajukan']);
    }

    public function test_menu_dan_hak_akses_modul_baru(): void
    {
        $mahasiswa = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI941']);
        $akunMhs = $this->akunUntukMahasiswa($mahasiswa);
        $akunDosen = $this->akunUntukDosen($this->dosen);

        foreach ([$akunMhs, $akunDosen, $this->admin] as $pengguna) {
            $label = collect(MenuNavigasi::untuk($pengguna))->flatMap(fn ($modul) => $modul['items'])->pluck('label')->all();
            $this->assertContains('MBKM', $label);
            $this->assertContains('RPL', $label);
            $this->assertContains('Blok Akademik', $label);
        }

        $this->actingAs($akunMhs)->get(route('mbkm.index'))->assertOk();
        $this->actingAs($akunMhs)->get(route('rpl.index'))->assertOk();
        $this->actingAs($akunMhs)->get(route('rpl.create'))->assertOk();
        $this->actingAs($akunMhs)->get(route('blok-akademik.index'))->assertOk();

        // Mahasiswa tidak boleh mengelola program/blok atau membuka laporan.
        $this->actingAs($akunMhs)->get(route('mbkm.program.create'))->assertForbidden();
        $this->actingAs($akunMhs)->post(route('blok-akademik.store'), [
            'nama' => 'Blok Liar',
            'tahun_akademik_id' => $this->tahun->id,
            'urutan' => 1,
        ])->assertForbidden();
        $this->actingAs($akunMhs)->get(route('rpl.laporan'))->assertForbidden();

        // Dosen bukan pembimbing tidak boleh mengelola pendaftaran MBKM.
        $program = $this->buatProgram();
        $pendaftar = MbkmPendaftar::create([
            'program_id' => $program->id,
            'mahasiswa_id' => $mahasiswa->id,
            'tanggal_daftar' => now()->toDateString(),
            'status' => 'diajukan',
        ]);
        $this->actingAs($akunDosen)->post(route('mbkm.terima', $pendaftar))->assertForbidden();
        $this->actingAs($akunDosen)->get(route('mbkm.pendaftaran.show', $pendaftar))->assertForbidden();
        $this->actingAs($this->admin)->get(route('mbkm.pendaftaran.show', $pendaftar))->assertOk();

        // RPL: mahasiswa lain tidak boleh melihat pengajuan orang lain.
        $mahasiswaLain = $this->buatMahasiswa($this->prodi, ['nim' => '2023TI942']);
        $akunLain = $this->akunUntukMahasiswa($mahasiswaLain);
        $pengajuan = RplPengajuan::create([
            'mahasiswa_id' => $mahasiswa->id,
            'tanggal_pengajuan' => now()->toDateString(),
            'status' => 'diajukan',
        ]);
        $this->actingAs($akunLain)->get(route('rpl.show', $pengajuan))->assertForbidden();
        $this->actingAs($akunLain)->post(route('rpl.setujui', $pengajuan))->assertForbidden();
    }
}
