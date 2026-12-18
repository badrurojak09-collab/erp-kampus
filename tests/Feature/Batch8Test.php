<?php

namespace Tests\Feature;

use App\Models\AkreditasiBorang;
use App\Models\AkreditasiButir;
use App\Models\AkreditasiInstitusi;
use App\Models\AkreditasiProdi;
use App\Models\AmiAuditor;
use App\Models\AmiInstrumen;
use App\Models\AmiPeriode;
use App\Models\AmiTemuan;
use App\Models\AmiTugas;
use App\Models\PengaturanSistem;
use App\Models\Rtm;
use App\Models\RtmTindakLanjut;
use App\Models\SpmiDokumen;
use App\Models\SpmiPpepItem;
use App\Models\SpmiSiklus;
use App\Models\SpmiStandar;
use App\Models\UnitKerja;
use App\Models\User;
use Database\Seeders\SpmiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch8Test extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    private function adminSpmi(): User
    {
        return $this->pengguna('admin_spmi');
    }

    private function unitBaak(): UnitKerja
    {
        return UnitKerja::firstOrCreate(['kode' => 'BAAK'], ['nama' => 'Bagian Akademik', 'jenis' => 'bagian']);
    }

    private function buatStandar(string $kode = 'SNP-UJI'): SpmiStandar
    {
        return SpmiStandar::create([
            'kode' => $kode,
            'nomor_urut' => 1,
            'nama' => 'Standar Uji',
            'kategori' => 'pembelajaran',
            'pernyataan' => 'Pernyataan standar uji.',
            'penanggung_jawab_unit_id' => $this->unitBaak()->id,
            'tahun_berlaku' => 2026,
            'is_aktif' => true,
        ]);
    }

    public function test_menu_dan_hak_akses_modul_mutu(): void
    {
        $this->buatFakultas('FT');
        $this->buatProdi('TI');
        $this->buatTahunAkademik();
        $this->buatStandar();

        $superAdmin = $this->pengguna('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan SPMI')
            ->assertSee('Standar Mutu')
            ->assertSee('Siklus PPEPP')
            ->assertSee('Temuan Audit')
            ->assertSee('Laporan Mutu')
            ->assertSee('RTM')
            ->assertDontSee('Segera');

        $adminSpmi = $this->adminSpmi();
        $this->actingAs($adminSpmi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan SPMI')
            ->assertSee('Dasbor SPMI');

        $adminAkademik = $this->pengguna('admin_akademik');
        $this->actingAs($adminAkademik)->get(route('spmi.index'))->assertOk();
        $this->actingAs($adminAkademik)->get(route('spmi.standar.index'))->assertOk()->assertSee('Standar Uji')->assertDontSee('Tambah Standar');
        $this->actingAs($adminAkademik)->get(route('spmi.standar.create'))->assertForbidden();
        $this->actingAs($adminAkademik)->post(route('spmi.standar.store'), [
            'kode' => 'SNP-X',
            'nama' => 'X',
            'kategori' => 'pembelajaran',
            'pernyataan' => 'X',
        ])->assertForbidden();
        $this->actingAs($adminAkademik)->get(route('rtm.create'))->assertForbidden();
        $this->actingAs($adminAkademik)->get(route('ami.periode.create'))->assertForbidden();

        foreach ([$this->pengguna('dosen'), $this->pengguna('mahasiswa')] as $pengguna) {
            $this->actingAs($pengguna)->get(route('spmi.index'))->assertForbidden();
            $this->actingAs($pengguna)->get(route('ami.index'))->assertForbidden();
            $this->actingAs($pengguna)->get(route('rtm.index'))->assertForbidden();
            $this->actingAs($pengguna)->get(route('akreditasi.index'))->assertOk();
            $this->actingAs($pengguna)->get(route('mutu.informasi'))
                ->assertOk()
                ->assertSee('Informasi Mutu')
                ->assertDontSee('Standar Mutu');
        }
    }

    public function test_crud_standar_indikator_dan_dokumen_mutu(): void
    {
        Storage::fake('unggahan');
        $this->buatFakultas('FT');
        $prodi = $this->buatProdi('TI');
        $admin = $this->adminSpmi();

        $this->actingAs($admin)->post(route('spmi.standar.store'), [
            'kode' => 'SNP-9',
            'nomor_urut' => 9,
            'nama' => 'Standar Inovasi',
            'kategori' => 'penelitian',
            'pernyataan' => 'Inovasi dosen terdokumentasi.',
            'penanggung_jawab_unit_id' => $this->unitBaak()->id,
            'tahun_berlaku' => 2026,
            'is_aktif' => 1,
        ])->assertRedirect(route('spmi.standar.index'));

        $standar = SpmiStandar::where('kode', 'SNP-9')->firstOrFail();

        $this->actingAs($admin)->put(route('spmi.standar.update', $standar), [
            'kode' => 'SNP-9',
            'nomor_urut' => 9,
            'nama' => 'Standar Inovasi Diperbarui',
            'kategori' => 'penelitian',
            'pernyataan' => 'Inovasi dosen terdokumentasi dan dinilai.',
            'tahun_berlaku' => 2026,
            'is_aktif' => 1,
        ])->assertRedirect(route('spmi.standar.index'));
        $this->assertSame('Standar Inovasi Diperbarui', $standar->fresh()->nama);

        $this->actingAs($admin)->post(route('spmi.standar.indikator.store', $standar), [
            'kode' => 'INV-1',
            'pernyataan' => 'Minimal satu inovasi per dosen per tahun.',
            'target' => '1',
            'satuan' => 'dokumen',
        ])->assertRedirect();
        $indikator = $standar->indikator()->firstOrFail();

        $this->actingAs($admin)->get(route('spmi.standar.index'))->assertOk()->assertSee('Standar Inovasi Diperbarui');
        $this->actingAs($admin)->get(route('spmi.standar.edit', $standar))->assertOk();

        $this->actingAs($admin)->delete(route('spmi.standar.indikator.destroy', [$standar, $indikator]))->assertRedirect();
        $this->assertDatabaseMissing('spmi_standar_indikator', ['id' => $indikator->id]);

        $this->actingAs($admin)->post(route('spmi.standar.store'), [
            'kode' => 'SNP-9',
            'nama' => 'Duplikat',
            'kategori' => 'penelitian',
            'pernyataan' => 'Duplikat.',
        ])->assertSessionHasErrors('kode');

        $this->actingAs($admin)->post(route('spmi.dokumen.store'), [
            'kode' => 'DOC-1',
            'judul' => 'SOP Pengujian Mutu',
            'jenis' => 'sop',
            'versi' => '01',
            'tahun' => 2026,
            'tanggal_terbit' => '2026-10-01',
            'status' => 'berlaku',
            'pemilik' => 'LPM',
            'ringkasan' => 'SOP pengujian.',
            'prodi_id' => $prodi->id,
            'file' => UploadedFile::fake()->create('sop.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('spmi.dokumen.index'));

        $dokumen = SpmiDokumen::where('kode', 'DOC-1')->firstOrFail();
        $this->assertNotEmpty($dokumen->file);
        Storage::disk('unggahan')->assertExists($dokumen->file);

        $this->actingAs($admin)->get(route('spmi.dokumen.index'))->assertOk()->assertSee('SOP Pengujian Mutu');
        $this->actingAs($admin)->get(route('spmi.dokumen.edit', $dokumen))->assertOk();

        $this->actingAs($admin)->put(route('spmi.dokumen.update', $dokumen), [
            'kode' => 'DOC-1',
            'judul' => 'SOP Pengujian Mutu Revisi',
            'jenis' => 'sop',
            'status' => 'revisi',
            'tahun' => 2026,
        ])->assertRedirect(route('spmi.dokumen.index'));
        $this->assertSame('revisi', $dokumen->fresh()->status);

        $this->actingAs($admin)->delete(route('spmi.dokumen.destroy', $dokumen))->assertRedirect(route('spmi.dokumen.index'));
        $this->assertDatabaseMissing('spmi_dokumen', ['id' => $dokumen->id]);
    }

    public function test_siklus_ppep_dan_capaian(): void
    {
        $tahun = $this->buatTahunAkademik();
        $standar = $this->buatStandar();
        $admin = $this->adminSpmi();

        $this->actingAs($admin)->post(route('spmi.siklus.store'), [
            'nama' => 'Siklus Uji 2026/2027',
            'tahun_akademik_id' => $tahun->id,
            'periode' => '2026/2027-Ganjil',
            'status' => 'berjalan',
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonth()->toDateString(),
        ])->assertRedirect();

        $siklus = SpmiSiklus::where('nama', 'Siklus Uji 2026/2027')->firstOrFail();

        $this->actingAs($admin)->post(route('spmi.siklus.item.store', $siklus), [
            'standar_id' => $standar->id,
            'target' => 100,
            'satuan' => '%',
        ])->assertRedirect();

        $item = SpmiPpepItem::where('siklus_id', $siklus->id)->firstOrFail();

        $this->actingAs($admin)->put(route('spmi.siklus.item.update', [$siklus, $item]), [
            'target' => 100,
            'satuan' => '%',
            'realisasi' => 80,
            'catatan_pelaksanaan' => 'Delapan dari sepuluh kelas memakai LMS.',
            'tercapai' => 1,
            'analisis_evaluasi' => 'Capaian belum memenuhi target.',
            'rekomendasi_evaluasi' => 'Perluas penggunaan LMS.',
            'tindakan_koreksi' => 'Pelatihan LMS untuk dosen.',
            'status_pengendalian' => 'proses',
            'tindak_lanjut' => 'Pelatihan minggu depan.',
        ])->assertRedirect();

        $item->refresh();
        $this->assertSame('80.00', (string) $item->realisasi);
        $this->assertSame('proses', $item->status_pengendalian);
        $this->assertTrue((bool) $item->tercapai);

        $this->actingAs($admin)->post(route('spmi.siklus.peningkatan.tarik', $siklus), [
            'tindak_lanjut' => 'Standarisasi kelas daring.',
        ])->assertRedirect();

        $item->refresh();
        $this->assertNotEmpty($item->rencana_peningkatan);

        $this->actingAs($admin)->put(route('spmi.siklus.status', $siklus), ['status' => 'dievaluasi'])->assertRedirect();
        $this->assertSame('dievaluasi', $siklus->fresh()->status);

        $this->actingAs($admin)->get(route('spmi.siklus.show', $siklus))
            ->assertOk()
            ->assertSee('Siklus Uji 2026/2027')
            ->assertSee('Standar Uji');
        $this->actingAs($admin)->get(route('spmi.siklus.pdf', $siklus))->assertOk();
    }

    public function test_ami_periode_auditor_tugas_instrumen_temuan_dan_tindakan(): void
    {
        $this->buatFakultas('FT');
        $prodi = $this->buatProdi('TI');
        $standar = $this->buatStandar();
        $admin = $this->adminSpmi();

        $this->actingAs($admin)->post(route('ami.periode.store'), [
            'nama' => 'AMI Uji 2026',
            'tahun' => 2026,
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDays(10)->toDateString(),
            'status' => 'berjalan',
            'lingkup' => 'Audit prodi TI.',
            'prodi_ids' => [$prodi->id],
            'standar_ids' => [$standar->id],
        ])->assertRedirect(route('ami.periode.index'));

        $periode = AmiPeriode::where('nama', 'AMI Uji 2026')->firstOrFail();

        $this->actingAs($admin)->post(route('ami.auditor.store'), [
            'nama' => 'Auditor Uji',
            'sertifikat' => 'Sertifikat Auditor 2026',
            'is_ketua' => 1,
        ])->assertRedirect(route('ami.auditor.index'));

        $auditor = AmiAuditor::where('nama', 'Auditor Uji')->firstOrFail();
        $this->assertTrue($auditor->is_ketua);

        $this->actingAs($admin)->post(route('ami.tugas.store'), [
            'periode_id' => $periode->id,
            'auditor_id' => $auditor->id,
            'prodi_id' => $prodi->id,
            'tanggal' => now()->addDays(3)->toDateString(),
            'ruang' => 'Ruang Audit',
            'status' => 'dijadwalkan',
        ])->assertRedirect(route('ami.tugas.index'));
        $this->assertTrue(AmiTugas::where('periode_id', $periode->id)->where('auditor_id', $auditor->id)->exists());

        $this->actingAs($admin)->post(route('ami.instrumen.store'), [
            'periode_id' => $periode->id,
            'standar_id' => $standar->id,
            'prodi_id' => $prodi->id,
            'pertanyaan' => 'Apakah RPS seluruh mata kuliah tersedia?',
            'bobot' => 2,
            'jawaban' => 'sebagian',
            'temuan' => 'Sebagian RPS belum ditandatangani.',
        ])->assertRedirect(route('ami.instrumen.index'));
        $this->assertTrue(AmiInstrumen::where('pertanyaan', 'Apakah RPS seluruh mata kuliah tersedia?')->exists());

        $this->actingAs($admin)->post(route('ami.temuan.store'), [
            'periode_id' => $periode->id,
            'uraian' => 'Temuan uji: RPS belum ditandatangani.',
            'kategori' => 'minor',
            'standar_id' => $standar->id,
            'prodi_id' => $prodi->id,
            'auditor_id' => $auditor->id,
            'tanggal' => now()->toDateString(),
            'status' => 'terbuka',
        ])->assertRedirect();

        $temuan = AmiTemuan::where('uraian', 'Temuan uji: RPS belum ditandatangani.')->firstOrFail();

        $this->actingAs($admin)->get(route('ami.temuan.show', $temuan))->assertOk()->assertSee('Temuan uji: RPS belum ditandatangani.');

        $this->actingAs($admin)->post(route('ami.temuan.tindakan.store', $temuan), [
            'tindakan' => 'Penandatanganan ulang RPS.',
            'penanggung_jawab' => 'Kaprodi TI',
            'tenggat' => now()->addDays(7)->toDateString(),
        ])->assertRedirect();

        $temuan->refresh();
        $this->assertSame('dalam_perbaikan', $temuan->status);
        $tindakan = $temuan->tindakan()->firstOrFail();
        $this->assertSame('menunggu', $tindakan->status_verifikasi);

        $this->actingAs($admin)->post(route('ami.temuan.tindakan.verifikasi', [$temuan, $tindakan]), [
            'hasil' => 'diterima',
            'catatan_verifikasi' => 'Bukti lengkap.',
        ])->assertRedirect();

        $this->assertSame('diterima', $tindakan->fresh()->status_verifikasi);
        $this->assertSame('selesai', $temuan->fresh()->status);
        $this->assertTrue($temuan->riwayat()->where('aksi', 'verifikasi_diterima')->exists());

        $this->actingAs($admin)->get(route('ami.laporan.index'))->assertOk();
        $this->actingAs($admin)->get(route('ami.laporan.pdf'))->assertOk();
        $this->actingAs($admin)->get(route('ami.laporan.csv'))->assertOk();
        $this->actingAs($admin)->get(route('ami.laporan.xlsx'))->assertOk();
    }

    public function test_rtm_tindak_lanjut_dan_cetak(): void
    {
        $tahun = $this->buatTahunAkademik();
        $admin = $this->adminSpmi();

        $this->actingAs($admin)->post(route('rtm.store'), [
            'tanggal' => now()->toDateString(),
            'tahun_akademik_id' => $tahun->id,
            'agenda' => 'Agenda RTM Uji',
            'peserta' => 'Pimpinan dan Kaprodi',
            'notulen' => 'Notulen rapat uji.',
        ])->assertRedirect();

        $rtm = Rtm::where('agenda', 'Agenda RTM Uji')->firstOrFail();

        $this->actingAs($admin)->post(route('rtm.tindak-lanjut.store', $rtm), [
            'uraian' => 'Tindak lanjut uji',
            'penanggung_jawab' => 'LPM',
            'tenggat' => now()->addDays(14)->toDateString(),
            'status' => 'proses',
        ])->assertRedirect();

        $tindakLanjut = RtmTindakLanjut::where('uraian', 'Tindak lanjut uji')->firstOrFail();

        $this->actingAs($admin)->put(route('rtm.tindak-lanjut.update', [$rtm, $tindakLanjut]), [
            'uraian' => 'Tindak lanjut uji',
            'penanggung_jawab' => 'LPM',
            'tenggat' => now()->addDays(14)->toDateString(),
            'status' => 'selesai',
        ])->assertRedirect();
        $this->assertSame('selesai', $tindakLanjut->fresh()->status);

        $this->actingAs($admin)->get(route('rtm.show', $rtm))->assertOk()->assertSee('Agenda RTM Uji')->assertSee('Tindak lanjut uji');
        $this->actingAs($admin)->get(route('rtm.pdf', $rtm))->assertOk();
        $csv = $this->actingAs($admin)->get(route('rtm.csv'));
        $csv->assertOk();
        $this->assertStringContainsString('Agenda RTM Uji', $csv->streamedContent());

        $this->actingAs($admin)->delete(route('rtm.tindak-lanjut.destroy', [$rtm, $tindakLanjut]))->assertRedirect();
        $this->assertDatabaseMissing('rtm_tindak_lanjut', ['id' => $tindakLanjut->id]);
    }

    public function test_akreditasi_riwayat_peringatan_persiapan_dan_institusi(): void
    {
        Storage::fake('unggahan');
        $this->buatFakultas('FT');
        $prodiTi = $this->buatProdi('TI');
        $prodiSi = $this->buatProdi('SI');
        $admin = $this->adminSpmi();

        $this->actingAs($admin)->post(route('akreditasi.prodi.store'), [
            'prodi_id' => $prodiTi->id,
            'peringkat' => 'Baik Sekali',
            'lembaga' => 'BAN-PT',
            'nomor_sk' => 'SK-1',
            'tanggal_sk' => today()->subYear()->toDateString(),
            'masa_berlaku_akhir' => today()->addYears(3)->toDateString(),
            'status' => 'aktif',
        ])->assertRedirect(route('akreditasi.index'));

        $this->actingAs($admin)->post(route('akreditasi.prodi.store'), [
            'prodi_id' => $prodiTi->id,
            'peringkat' => 'Unggul',
            'lembaga' => 'BAN-PT',
            'nomor_sk' => 'SK-2',
            'tanggal_sk' => today()->subMonth()->toDateString(),
            'masa_berlaku_akhir' => today()->addYears(5)->toDateString(),
            'status' => 'aktif',
            'file_sk' => UploadedFile::fake()->create('sk.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('akreditasi.index'));

        $this->assertSame(2, AkreditasiProdi::where('prodi_id', $prodiTi->id)->count());
        $this->assertSame('SK-2', $prodiTi->fresh()->akreditasiTerbaru->nomor_sk);
        $this->assertSame('aman', $prodiTi->fresh()->akreditasiTerbaru->status_peringatan);

        $this->actingAs($admin)->post(route('akreditasi.prodi.store'), [
            'prodi_id' => $prodiSi->id,
            'peringkat' => 'Baik',
            'lembaga' => 'BAN-PT',
            'nomor_sk' => 'SK-KRITIS',
            'tanggal_sk' => today()->subYear()->toDateString(),
            'masa_berlaku_akhir' => today()->addMonths(2)->toDateString(),
            'status' => 'aktif',
        ])->assertRedirect();

        $this->assertSame('kritis', $prodiSi->fresh()->akreditasiTerbaru->status_peringatan);

        $prodiSiLain = $this->buatProdi('SI2');

        $this->actingAs($admin)->post(route('akreditasi.prodi.store'), [
            'prodi_id' => $prodiSiLain->id,
            'peringkat' => 'Baik',
            'lembaga' => 'BAN-PT',
            'nomor_sk' => 'SK-LEWAT',
            'tanggal_sk' => today()->subYears(2)->toDateString(),
            'masa_berlaku_akhir' => today()->subMonth()->toDateString(),
            'status' => 'aktif',
        ])->assertRedirect();

        $this->assertSame('kedaluwarsa', $prodiSiLain->fresh()->akreditasiTerbaru->status_peringatan);

        $this->actingAs($admin)->get(route('akreditasi.index'))
            ->assertOk()
            ->assertSee('SK-2')
            ->assertSee('Kedaluwarsa');
        $this->actingAs($admin)->get(route('akreditasi.prodi.index'))->assertOk()->assertSee('Program Studi TI');
        $this->actingAs($admin)->get(route('akreditasi.prodi.show', $prodiTi))
            ->assertOk()
            ->assertSee('SK-2')
            ->assertSee('SK-1');

        $akreditasiLama = AkreditasiProdi::where('nomor_sk', 'SK-1')->firstOrFail();
        $this->actingAs($admin)->get(route('akreditasi.prodi.edit', $akreditasiLama))->assertOk();
        $this->actingAs($admin)->put(route('akreditasi.prodi.update', $akreditasiLama), [
            'prodi_id' => $prodiTi->id,
            'peringkat' => 'Baik',
            'lembaga' => 'BAN-PT',
            'nomor_sk' => 'SK-1',
            'tanggal_sk' => today()->subYear()->toDateString(),
            'masa_berlaku_akhir' => today()->addYears(3)->toDateString(),
            'status' => 'riwayat',
            'keterangan' => 'Diperbarui.',
        ])->assertRedirect(route('akreditasi.index'));
        $this->assertSame('Diperbarui.', $akreditasiLama->fresh()->keterangan);

        $this->actingAs($admin)->post(route('akreditasi.borang.store'), [
            'prodi_id' => $prodiTi->id,
            'nama' => 'Borang Uji TI',
            'jenis' => 'borang',
            'file' => UploadedFile::fake()->create('borang.pdf', 100, 'application/pdf'),
            'keterangan' => 'Borang program studi.',
        ])->assertRedirect();
        $borang = AkreditasiBorang::where('nama', 'Borang Uji TI')->firstOrFail();
        $this->assertNotEmpty($borang->file);

        $this->actingAs($admin)->post(route('akreditasi.butir.store'), [
            'prodi_id' => $prodiTi->id,
            'nomor' => '1',
            'butir' => 'Butir uji pemenuhan',
            'status' => 'ada',
            'catatan' => 'Catatan butir.',
        ])->assertRedirect();
        $butir = AkreditasiButir::where('butir', 'Butir uji pemenuhan')->firstOrFail();

        $this->actingAs($admin)->put(route('akreditasi.butir.update', $butir), [
            'prodi_id' => $prodiTi->id,
            'nomor' => '1',
            'butir' => 'Butir uji pemenuhan',
            'status' => 'tidak',
            'catatan' => 'Belum lengkap.',
        ])->assertRedirect();
        $this->assertSame('tidak', $butir->fresh()->status);

        $this->actingAs($admin)->get(route('akreditasi.prodi.show', $prodiTi))
            ->assertOk()
            ->assertSee('Borang Uji TI')
            ->assertSee('Butir uji pemenuhan');

        $this->actingAs($admin)->delete(route('akreditasi.butir.destroy', $butir))->assertRedirect();
        $this->actingAs($admin)->delete(route('akreditasi.borang.destroy', $borang))->assertRedirect();
        $this->assertDatabaseMissing('akreditasi_borang', ['id' => $borang->id]);

        $this->actingAs($admin)->get(route('akreditasi.institusi.edit'))->assertOk()->assertSee('Riwayat');
        $this->actingAs($admin)->put(route('akreditasi.institusi.update'), [
            'peringkat' => 'Baik Sekali',
            'lembaga' => 'BAN-PT',
            'nomor_sk' => 'INST-1',
            'tanggal_sk' => today()->subYear()->toDateString(),
            'masa_berlaku_akhir' => today()->addYears(2)->toDateString(),
            'status' => 'aktif',
            'keterangan' => 'Data institusi uji.',
        ])->assertRedirect(route('akreditasi.index'));
        $this->assertSame('INST-1', AkreditasiInstitusi::aktif()->nomor_sk);
        $this->assertSame(1, AkreditasiInstitusi::where('nomor_sk', 'INST-1')->count());

        $this->actingAs($admin)->get(route('akreditasi.institusi.persiapan'))->assertOk()->assertSee('Persiapan Reakreditasi Institusi');

        $this->actingAs($admin)->post(route('akreditasi.institusi.store'), [
            'peringkat' => 'Unggul',
            'lembaga' => 'BAN-PT',
            'nomor_sk' => 'INST-2',
            'tanggal_sk' => today()->toDateString(),
            'masa_berlaku_akhir' => today()->addYears(5)->toDateString(),
            'status' => 'aktif',
        ])->assertRedirect(route('akreditasi.institusi.edit'));

        $institusiBaru = AkreditasiInstitusi::where('nomor_sk', 'INST-2')->firstOrFail();
        $this->actingAs($admin)->get(route('akreditasi.institusi.item.edit', $institusiBaru))->assertOk();
        $this->actingAs($admin)->delete(route('akreditasi.institusi.destroy', $institusiBaru))->assertRedirect();
        $this->assertDatabaseMissing('akreditasi_institusi', ['id' => $institusiBaru->id]);

        $this->actingAs($admin)->delete(route('akreditasi.prodi.destroy', $akreditasiLama))->assertRedirect();
        $this->assertDatabaseMissing('akreditasi_prodi', ['id' => $akreditasiLama->id]);
    }

    public function test_laporan_mutu_pdf_csv_xlsx(): void
    {
        $admin = $this->adminSpmi();

        $this->actingAs($admin)->get(route('spmi.laporan.index'))->assertOk();

        foreach (['capaian', 'temuan', 'akreditasi'] as $jenis) {
            $this->actingAs($admin)->get(route('spmi.laporan.'.$jenis.'.pdf'))->assertOk();
            $csv = $this->actingAs($admin)->get(route('spmi.laporan.'.$jenis.'.csv'));
            $csv->assertOk();
            $this->assertNotSame('', trim($csv->streamedContent()));
            $this->actingAs($admin)->get(route('spmi.laporan.'.$jenis.'.xlsx'))->assertOk();
        }
    }

    public function test_seeder_spmi_ami_dan_akun_admin_spmi(): void
    {
        $this->seed();

        $this->assertSame('STMIK AL-FATH', PengaturanSistem::aktif()->nama_institusi);

        $admin = User::where('email', 'spmi@kampus.test')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole('admin_spmi'));
        $this->assertTrue(Hash::check('Kampus123!', $admin->password));

        $this->assertGreaterThanOrEqual(8, SpmiStandar::count());
        $this->assertGreaterThanOrEqual(5, SpmiDokumen::count());
        $this->assertGreaterThanOrEqual(1, SpmiSiklus::count());
        $this->assertGreaterThanOrEqual(1, SpmiPpepItem::count());
        $this->assertGreaterThanOrEqual(2, AmiPeriode::count());
        $this->assertGreaterThanOrEqual(2, AmiAuditor::count());
        $this->assertGreaterThanOrEqual(2, AmiTugas::count());
        $this->assertGreaterThanOrEqual(4, AmiInstrumen::count());
        $this->assertGreaterThanOrEqual(3, AmiTemuan::count());
        $this->assertTrue(Rtm::exists());
        $this->assertTrue(RtmTindakLanjut::exists());
        $this->assertTrue(AkreditasiBorang::exists());
        $this->assertTrue(AkreditasiButir::exists());

        $this->actingAs($admin)->get(route('spmi.index'))->assertOk()->assertSee('Dasbor SPMI');
        $this->actingAs($admin)->get(route('ami.index'))->assertOk();
        $this->actingAs($admin)->get(route('akreditasi.prodi.index'))->assertOk();

        $sebelum = [
            SpmiStandar::count(),
            SpmiDokumen::count(),
            SpmiSiklus::count(),
            AmiPeriode::count(),
            AmiTemuan::count(),
            Rtm::count(),
            AkreditasiBorang::count(),
            AkreditasiButir::count(),
        ];

        $this->seed(SpmiSeeder::class);

        $sesudah = [
            SpmiStandar::count(),
            SpmiDokumen::count(),
            SpmiSiklus::count(),
            AmiPeriode::count(),
            AmiTemuan::count(),
            Rtm::count(),
            AkreditasiBorang::count(),
            AkreditasiButir::count(),
        ];

        $this->assertSame($sebelum, $sesudah, 'Seeder SPMI tidak idempoten.');
    }
}
